<?php

namespace App\Contracts;

/** What every item on the site can tell about itself: designs, boxes and catalogues. */
interface Product
{
    public function displayName(): string;

    /** Its public page. */
    public function url(): string;

    /** Its main photo, or a placeholder. */
    public function previewUrl(): string;
}
