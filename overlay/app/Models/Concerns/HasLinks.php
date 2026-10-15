<?php

namespace App\Models\Concerns;

/** Adds a HATEOAS-style "_links" object to the JSON of a model. */
trait HasLinks
{
    abstract protected function hypermedia(): array;

    public function toArray()
    {
        return array_merge(parent::toArray(), ['_links' => $this->hypermedia()]);
    }
}
