<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Fresns\MarketManager\Services;

use Fresns\CmdWordManager\Traits\CmdWordResponseTrait;
use Fresns\MarketManager\Models\App;
use Illuminate\Support\Facades\Http;

class MarketManagerService
{
    use CmdWordResponseTrait;

    public function appDownload(array $wordBody)
    {
        if (empty($wordBody['fskey'])) {
            return $this->failure(21005, 'fskey cannot be empty');
        }

        $app = App::withTrashed()->where('fskey', $wordBody['fskey'])->first();
        if ($app) {
            $appResponse = Http::market()->get('/api/v3/upgrade', [
                'fskey' => $app->fskey,
                'version' => $app->version,
                'upgradeCode' => $app->upgrade_code,
                'type' => 'download',
            ]);
        } else {
            $appResponse = Http::market()->get('/api/v3/download', [
                'fskey' => $wordBody['fskey'],
                'type' => 'download',
            ]);
        }

        // a response without code is not from the market api (e.g. 404 page or proxy error)
        if ($appResponse->failed() || is_null($appResponse->json('code'))) {
            return $this->failure(12000, 'Error: request failed (host or api)');
        }

        if ($appResponse->json('code') === 0) {
            $data = $appResponse->json('data');

            $result = collect($data)->only([
                'fskey',
                'type',
                'version',
                'name',
                'description',
                'author',
                'authorLink',
                'zipBall',
                'upgradeCode',
            ])->all();

            $result['type'] = 'app';

            event('app:handleData', [$result]);
        }

        return $this->success($appResponse->json('data'), $appResponse->json('message'), $appResponse->json('code'));
    }
}
