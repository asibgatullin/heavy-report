<?php

namespace HeavyReport\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->file_name,
            'download_url' => $this->resource->getDownloadUrl(),
        ];
    }
}
