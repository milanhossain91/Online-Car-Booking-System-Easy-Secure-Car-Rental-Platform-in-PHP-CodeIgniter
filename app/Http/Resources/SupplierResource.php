<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'company_name' => $this->company_name,
            'address' => $this->address,
            'status' => (int) $this->status,
            'purchaseCount' => $this->purchases->count(),
            'purchaseTotal' => $this->purchaseTotal(),
            'purTotalDiscount' => $this->purTotalDiscount(),
            'purchaseTotalPaid' => $this->purchaseTotalPaid(),
            'purchaseTotalDue' => $this->purchaseTotalDue(),
        ];
    }
}
