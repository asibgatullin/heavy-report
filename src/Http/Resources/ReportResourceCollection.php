<?php

namespace HeavyReport\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ReportResourceCollection extends ResourceCollection
{
    /**
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => ReportResource::collection($this->collection),
        ];
    }
}
