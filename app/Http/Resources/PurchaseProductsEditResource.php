<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseProductsEditResource extends JsonResource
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
            'supplier_id' => $this->supplier_id,
            'discount' => $this->discount,
            'transport' => $this->transport,
            'tax_id' => $this->tax_id,
            'sub_total' => round($this->sub_total),
            'po_reference' => $this->po_reference,
            'payment_terms' => $this->payment_terms,
            'po_date' => $this->po_date,
            'note' => $this->note,
            'purchase_date' => $this->purchase_date,
            'status' => $this->status,
            'totalPaid' => $this->purchaseTotalPaid(),
            'addPayment' => $this->addPayment,
            'selectedProducts' => PurchaseProductEditResource::collection($this->purchaseProducts),
            'payments' => $this->purchasePayments,

        ];
    }
}
