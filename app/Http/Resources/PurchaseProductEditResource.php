<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class PurchaseProductEditResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'slug' => $this->product->slug,
            'qty' => $this->quantity,
            'unitCost' => $this->unit_cost,
            'unitPrice' => $this->purchase_price,
            'productTax' => $this->product->productTax->rate,

        ];
    }
}
