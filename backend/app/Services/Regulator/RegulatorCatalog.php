<?php

namespace App\Services\Regulator;

use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\Lisa\LisaException;
use App\Services\Regulator\Lisa\LisaVehicleModel;
use App\Services\Regulator\Lisa\LisaVehicleType;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Validation\ValidationException;

/**
 * The authority's vehicle classes (main type → specific model → optional detail model), which decide
 * the compulsory premium. Cached, as they change rarely.
 *
 * A vehicle keeps a snapshot of its class (vehicles.regulator_class):
 *   { "type": {"id", "number", "name"}, "spec": {"id", "name"}, "detail": {"id", "name"} | null }
 */
class RegulatorCatalog
{
    private const KEY = 'regulator:catalog:v1:';

    public function __construct(
        private readonly LisaClient $client,
        private readonly Cache $cache,
    ) {}

    /**
     * Active main types, in catalog order.
     *
     * @return list<LisaVehicleType>
     *
     * @throws LisaException
     */
    public function types(): array
    {
        return $this->remember('types', function () {
            $types = array_values(array_filter(
                $this->client->vehicleTypes(),
                fn (LisaVehicleType $type) => ! $type->deactivated && $type->id !== '' && $type->name !== '',
            ));
            usort($types, fn (LisaVehicleType $a, LisaVehicleType $b) => $a->number <=> $b->number);

            return $types;
        });
    }

    /**
     * @return list<LisaVehicleModel>
     *
     * @throws LisaException
     */
    public function specs(string $typeId): array
    {
        return $this->remember('specs:'.$typeId, fn () => $this->sorted($this->client->vehicleSpecs($typeId)));
    }

    /**
     * @return list<LisaVehicleModel>
     *
     * @throws LisaException
     */
    public function details(string $typeId): array
    {
        return $this->remember('details:'.$typeId, fn () => $this->sorted($this->client->vehicleDetails($typeId)));
    }

    public function type(string $typeId): ?LisaVehicleType
    {
        return collect($this->types())->first(fn (LisaVehicleType $type) => $type->id === $typeId);
    }

    /**
     * Check the chosen ids against the catalog and return the snapshot stored on the vehicle.
     * Names come from the catalog, never from the client.
     *
     * @return array{type: array{id: string, number: int, name: string}, spec: array{id: string, name: string}, detail: array{id: string, name: string}|null}
     *
     * @throws ValidationException
     * @throws LisaException
     */
    public function classify(string $typeId, string $specId, ?string $detailId = null): array
    {
        $type = $this->type($typeId)
            ?? throw ValidationException::withMessages(['regulator_type_id' => __('messages.regulator.unknown_class')]);

        $spec = $this->find($this->specs($typeId), $specId)
            ?? throw ValidationException::withMessages(['regulator_spec_id' => __('messages.regulator.unknown_class')]);

        $detail = null;

        if (filled($detailId)) {
            $detail = $this->find($this->details($typeId), (string) $detailId)
                ?? throw ValidationException::withMessages(['regulator_detail_id' => __('messages.regulator.unknown_class')]);
        }

        return [
            'type' => ['id' => $type->id, 'number' => $type->number, 'name' => $type->name],
            'spec' => ['id' => $spec->id, 'name' => $spec->name],
            'detail' => $detail ? ['id' => $detail->id, 'name' => $detail->name] : null,
        ];
    }

    /**
     * Types 7 (goods transport / head tractor) and 9 (trailer) are priced by declared tonnage.
     */
    public static function needsTonnage(int $typeNumber): bool
    {
        return in_array($typeNumber, [7, 9], true);
    }

    /**
     * @param  list<LisaVehicleModel>  $models
     */
    private function find(array $models, string $id): ?LisaVehicleModel
    {
        return collect($models)->first(fn (LisaVehicleModel $model) => $model->id === $id);
    }

    /**
     * @param  list<LisaVehicleModel>  $models
     * @return list<LisaVehicleModel>
     */
    private function sorted(array $models): array
    {
        $models = array_values(array_filter($models, fn (LisaVehicleModel $model) => $model->id !== '' && $model->name !== ''));
        usort($models, fn (LisaVehicleModel $a, LisaVehicleModel $b) => $a->number <=> $b->number);

        return $models;
    }

    /**
     * Failures are not cached, so the next request asks the authority again.
     *
     * @template T
     *
     * @param  callable(): T  $load
     * @return T
     */
    private function remember(string $key, callable $load): mixed
    {
        $minutes = max(1, (int) config('insurance.regulator.catalog_cache_minutes'));

        return $this->cache->remember(self::KEY.$key, now()->addMinutes($minutes), $load);
    }
}
