<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SalesListResource extends JsonResource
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
            'sale_date' => $this->sale_date,
            'note' => $this->note,
            'subtotal' => round($this->subtotal, 2),
            'vattotal' => $this->vattotal,
            'totalamount' => round($this->totalamount, 2),
            'discount' => round($this->discount, 2),
            'paidamount' => round($this->paidamount, 2),
            'dueamount' => round($this->dueamount, 2),
        ];
    }
}
