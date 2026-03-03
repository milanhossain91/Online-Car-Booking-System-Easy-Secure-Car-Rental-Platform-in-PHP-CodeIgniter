<?php

namespace App\Models;

use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\PackSize;
use App\Models\ProductVariationAttribute;
use App\Models\ProductVariation;
use App\Models\ProductPrice;
use App\Models\ProductInventory;
use App\Models\ProductLocation;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    // use Sluggable, HasFactory;
    use  SoftDeletes, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    // protected $fillable = [
    //     'name', 'slug', 'code', 'model', 'barcode_symbology', 'subcategory_id', 'brand_id', 'unit_id', 'tax_id', 'tax_type', 'purchase_price', 'regular_price', 'discount', 'inventory_count', 'alert_qty', 'note', 'status', 'image_path',
    // ];
    protected $guarded = [];

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    // public function sluggable(): array
    // {
    //     return [
    //         'slug' => [
    //             'source' => 'name',
    //         ],
    //     ];
    // }

    protected $casts = [
        'tags' => 'array'
    ];

    // return product discount amount
    // public function discountAmount()
    // {
    //     $discount = 0;
    //     if ($this->discount > 0) {
    //         $discount = ($this->discount / 100) * $this->regular_price;
    //     }

    //     return $discount;
    // }

    // // return product tax
    // public function taxAmount()
    // {
    //     $totalTax = $tax = 0;
    //     $currentPrice = $this->regular_price - $this->discountAmount();
    //     $productTax = $this->productTax;
    //     if ($productTax->rate > 0) {
    //         $tax = ($productTax->rate / 100);
    //     }

    //     if ($this->tax_type == 'Exclusive') {
    //         $totalTax = $currentPrice * $tax;
    //     } else {
    //         $totalTax = $currentPrice - ($currentPrice / (1 + $tax));
    //     }

    //     return round($totalTax, 2);
    // }

    // // return product  price with discount
    // public function priceWithDiscount()
    // {
    //     return round($this->regular_price - $this->discountAmount(), 2);
    // }

    // // return product selling price
    // public function sellingPrice()
    // {
    //     $price = 0;
    //     if ($this->tax_type == 'Exclusive') {
    //         $price = $this->regular_price - $this->discountAmount() + $this->taxAmount();
    //     } else {
    //         $price = (($this->regular_price - $this->discountAmount()) / (1 + $this->productTax->rate / 100)) + $this->taxAmount();
    //     }

    //     return round($price, 2);
    // }

    // // return purchase qty
    // public function purchaseQty()
    // {
    //     $purchaseProducts = $this->purchaseProducts;

    //     return isset($purchaseProducts) ? $purchaseProducts->sum('quantity') : 0;
    // }

    // // return invoice qty
    // public function invoiceQty()
    // {
    //     $invoiceProducts = $this->invoiceProducts;

    //     return isset($invoiceProducts) ? $invoiceProducts->sum('quantity') : 0;
    // }

    // // return invoice return qty
    // public function invoiceReturnQty()
    // {
    //     $invoiceReturnProducts = $this->invoiceReturnProducts;

    //     return isset($invoiceReturnProducts) ? $invoiceReturnProducts->sum('quantity') : 0;
    // }

    // // return increment adjustments
    // public function incrementAdjustments()
    // {
    //     $incrementAdjustments = $this->adjustmentProducts;

    //     return isset($incrementAdjustments) ? $incrementAdjustments->where('type', 1)->sum('quantity') : 0;
    // }

    // // return decrement adjustments
    // public function decrementAdjustments()
    // {
    //     $decrementAdjustments = $this->adjustmentProducts;

    //     return isset($decrementAdjustments) ? $decrementAdjustments->where('type', 0)->sum('quantity') : 0;
    // }

    // /**
    //  * Return relation with PurchaseProduct Model
    //  */
    // public function purchaseProducts()
    // {
    //     return $this->hasMany(Purchases::class, 'product_id');
    // }

    // /**
    //  * Return relation with InvoiceProduct Model
    //  */
    // public function invoiceProducts()
    // {
    //     return $this->hasMany(InvoiceProduct::class, 'product_id');
    // }

    // /**
    //  * Return relation with InvoiceReturnProduct Model
    //  */
    // public function invoiceReturnProducts()
    // {
    //     return $this->hasMany(InvoiceReturnProduct::class, 'product_id');
    // }

    // /**
    //  * Return relation with AdjustmentProduct Model
    //  */
    // public function adjustmentProducts()
    // {
    //     return $this->hasMany(AdjustmentProduct::class, 'product_id');
    // }

    // /**
    //  * Get the category that owns the product.
    //  */
    // public function proSubCategory()
    // {
    //     return $this->belongsTo(Subcategory::class, 'subcategory_id');
    // }

    // /**
    //  * Get the unit.
    //  */
    // public function productUnit()
    // {
    //     return $this->belongsTo(Unit::class, 'unit_id');
    // }

    // /**
    //  * Get the brand.
    //  */
    // public function productBrand()
    // {
    //     return $this->belongsTo(Brand::class, 'brand_id');
    // }

    // /**
    //  * Get the tax.
    //  */
    // public function productTax()
    // {
    //     return $this->belongsTo(VatRate::class, 'tax_id');
    // }
    public function category()
    {
        return $this->hasOne(Category::class, 'id', 'category_id');
    }
    public function supplier()
    {
        return $this->hasOne(Supplier::class, 'id', 'supplier_id');
    }
    public function generic()
    {
        return $this->hasOne(Generic::class, 'id', 'generic_id');
    }
    public function manufacturer()
    {
        return $this->hasOne(Manufacturer::class, 'id', 'manufacturer_id');
    }
    public function strength()
    {
        return $this->hasOne(Strength::class, 'id', 'strength_id');
    }

    public function packSize()
    {
        return $this->hasOne(PackSize::class);
    }

    public function productVariationAttributes()
    {
        return $this->hasMany(ProductVariationAttribute::class);
    }

    public function productVariations()
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function productPrices()
    {
        return $this->hasOne(ProductPrice::class);
    }

    public function productInventories()
    {
        return $this->hasOne(ProductInventory::class);
    }

    public function productLocations()
    {
        return $this->hasOne(ProductLocation::class);
    }

    public function productImages()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function stockBatches()
    {
        // return $this->hasMany(StockBatch::class);
        return $this->hasMany(StockBatch::class, 'product_id');
    }


    public function purchases()
    {
        return $this->belongsToMany(
            Purchase::class,       // Related model
            'purchase_products',   // Pivot table name
            'product_id',          // Foreign key on the pivot table referencing Product
            'purchase_id'          // Foreign key on the pivot table referencing Purchase
        )->withPivot('tp', 'vat', 'id');  // Include pivot table fields (quantity, price)
    }
}
