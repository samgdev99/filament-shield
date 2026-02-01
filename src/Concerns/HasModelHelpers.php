<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns;

trait HasModelHelpers
{
    
    public function getModelPermissions(string $key): ?array
    {
        return array_values($this->getModelPolicyActionsWithPermissions($key));
    }

    public function getModelPolicyActions(string $key): ?array
    {
        return array_keys($this->getModelPolicyActionsWithPermissions($key));
    }

    public function getModelPermissionsWithLabels(string $key): ?array
    {
        return collect(
            data_get(
                target: $this->getModels(),
                key: $key . '.permissions'
            )
        )
            ->mapWithKeys(fn (array $permission): array => [$permission['key'] => $permission['label']])
            ->toArray();
    }

    public function getModelPolicyActionsWithPermissions(string $key): ?array
    {
        return collect(data_get(
            target: $this->getModels(),
            key: $key . '.permissions'
        ))
            ->mapWithKeys(fn (array $permission, string $action): array => [$action => $permission['key']])
            ->toArray();
    }

    public function getAllModelPermissionsWithLabels(): array
    {
        return once(
            fn (): array => collect($this->getModels())
                ->flatMap(
                    fn (array $model): array => $this->getModelPermissionsWithLabels(
                        $model['modelFqcn']
                    )
                )
                ->toArray()
        );
    }
}
