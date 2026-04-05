<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait AuthenticatableResourceHelper
{
    protected function getApiUser(?Request $request = null)
    {
        return ($request ?? request())->user('api');
    }

    protected function getUserCountryId(?Request $request = null)
    {
        return $this->getApiUser($request)?->settings?->local_country_id;
    }

    protected function getUserCurrency(?Request $request = null)
    {
        return $this->getApiUser($request)?->settings?->localCountry;
    }

    protected function hasApiUser(?Request $request = null): bool
    {
        return !is_null($this->getApiUser($request));
    }
}
