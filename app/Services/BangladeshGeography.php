<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use JsonException;

class BangladeshGeography
{
    private ?array $data = null;

    /**
     * @throws JsonException
     */
    private function data(): array
    {
        if ($this->data === null) {
            $this->data = json_decode(
                File::get(public_path('data/bangladesh-geography.json')),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $this->data;
    }

    public function districts(): array
    {
        $districts = $this->data()['districts'];
        usort($districts, fn (array $first, array $second): int => strcasecmp($first['name'], $second['name']));

        return $districts;
    }

    public function districtIds(): array
    {
        return array_column($this->districts(), 'id');
    }

    public function district(string $id): ?array
    {
        foreach ($this->districts() as $district) {
            if ($district['id'] === $id) {
                return $district;
            }
        }

        return null;
    }

    public function upazilasForDistrict(string $districtId): array
    {
        $upazilas = array_values(array_filter(
            $this->data()['upazilas'],
            fn (array $upazila): bool => $upazila['district_id'] === $districtId
        ));
        usort($upazilas, fn (array $first, array $second): int => strcasecmp($first['name'], $second['name']));

        return $upazilas;
    }

    public function upazilaIdsForDistrict(string $districtId): array
    {
        return array_column($this->upazilasForDistrict($districtId), 'id');
    }

    public function upazila(string $id): ?array
    {
        foreach ($this->data()['upazilas'] as $upazila) {
            if ($upazila['id'] === $id) {
                return $upazila;
            }
        }

        return null;
    }

    public function upazilasGroupedByDistrict(): array
    {
        return collect($this->data()['upazilas'])
            ->groupBy('district_id')
            ->map(function (Collection $upazilas): array {
                $sortedUpazilas = $upazilas->sortBy(
                    fn (array $upazila): string => mb_strtolower($upazila['name']),
                    SORT_STRING
                );

                return $sortedUpazilas
                    ->map(fn (array $upazila): array => [
                        'id' => $upazila['id'],
                        'name' => $upazila['name'],
                        'bn_name' => $upazila['bn_name'],
                    ])
                    ->values()
                    ->all();
            })
            ->all();
    }
}
