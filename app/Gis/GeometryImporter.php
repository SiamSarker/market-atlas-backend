<?php

namespace App\Gis;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Turns an uploaded boundary file into a normalised list of parcels.
 *
 * GeoJSON is parsed directly (no external dependency). KML / KMZ / Shapefile(zip)
 * are converted with ogr2ogr (GDAL) when available — mirroring the original pipeline.
 *
 * Per-source attribute schemas vary, so `ref`/`label` are resolved from a list of
 * candidate property keys (the generic equivalent of the original per-state mapping).
 */
class GeometryImporter
{
    private const REF_KEYS = ['ref', 'id', 'tenement', 'title', 'titleid', 'displaynam', 'tenement_label', 'tno', 'name'];
    private const LABEL_KEYS = ['label', 'holder', 'owner', 'own_name', 'pty_name', 'licensee', 'name'];

    /** @return list<array{ref:string,label:?string,geojson:string}> */
    public function import(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $raw = match (true) {
            in_array($ext, ['geojson', 'json'], true) => (string) file_get_contents($path),
            in_array($ext, ['kml', 'kmz', 'shp', 'zip'], true) => $this->convertWithOgr($path, $ext),
            default => throw new RuntimeException("Unsupported file type: .{$ext}"),
        };

        return $this->parseFeatures($raw);
    }

    public function ogrAvailable(): bool
    {
        return $this->ogrPath() !== null;
    }

    /** @return list<array{ref:string,label:?string,geojson:string}> */
    private function parseFeatures(string $raw): array
    {
        $data = json_decode($raw, true);
        if (! is_array($data)) {
            throw new RuntimeException('File is not valid GeoJSON.');
        }

        $features = match ($data['type'] ?? null) {
            'FeatureCollection' => $data['features'] ?? [],
            'Feature' => [$data],
            'Polygon', 'MultiPolygon' => [['type' => 'Feature', 'geometry' => $data, 'properties' => []]],
            default => throw new RuntimeException('Unsupported GeoJSON: expected FeatureCollection, Feature, or (Multi)Polygon.'),
        };

        $out = [];
        $i = 0;
        foreach ($features as $feature) {
            $geometry = $feature['geometry'] ?? null;
            if (! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
                continue; // parcels are areas; skip points/lines
            }
            $props = array_change_key_case($feature['properties'] ?? [], CASE_LOWER);

            $out[] = [
                'ref' => $this->pick($props, self::REF_KEYS) ?? ($feature['id'] ?? null) ?? 'PARCEL-'.(++$i),
                'label' => $this->pick($props, self::LABEL_KEYS),
                'geojson' => json_encode($geometry),
            ];
        }

        if ($out === []) {
            throw new RuntimeException('No polygon features found in the upload.');
        }

        return $out;
    }

    private function pick(array $props, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (isset($props[$k]) && $props[$k] !== '') {
                return (string) $props[$k];
            }
        }

        return null;
    }

    private function convertWithOgr(string $path, string $ext): string
    {
        $ogr = $this->ogrPath();
        if ($ogr === null) {
            throw new RuntimeException(
                'ogr2ogr (GDAL) is not installed, so .'.$ext.' conversion is unavailable here. '.
                'Upload GeoJSON instead, or install GDAL.'
            );
        }

        // KMZ / zipped shapefiles are read through GDAL's virtual zip filesystem.
        $input = in_array($ext, ['kmz', 'zip'], true) ? "/vsizip/{$path}" : $path;
        $out = tempnam(sys_get_temp_dir(), 'ogr').'.geojson';

        $process = new Process([$ogr, '-f', 'GeoJSON', '-t_srs', 'EPSG:4326', $out, $input]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('ogr2ogr conversion failed: '.trim($process->getErrorOutput()));
        }

        $geojson = (string) file_get_contents($out);
        @unlink($out);

        return $geojson;
    }

    private function ogrPath(): ?string
    {
        foreach (['ogr2ogr', '/usr/local/bin/ogr2ogr', '/opt/homebrew/bin/ogr2ogr'] as $candidate) {
            $which = Process::fromShellCommandline('command -v '.escapeshellarg($candidate));
            $which->run();
            if ($which->isSuccessful() && trim($which->getOutput()) !== '') {
                return trim($which->getOutput());
            }
        }

        return null;
    }
}
