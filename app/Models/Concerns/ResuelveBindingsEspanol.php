<?php

namespace App\Models\Concerns;

trait ResuelveBindingsEspanol
{
    protected function childRouteBindingRelationshipName($childType)
    {
        $relaciones = $this->relacionesDeRuta();

        return $relaciones[$childType]
            ?? parent::childRouteBindingRelationshipName($childType);
    }

    protected function relacionesDeRuta(): array
    {
        return [];
    }
}
