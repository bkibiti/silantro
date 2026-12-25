<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccExpenseCategory extends Model
{
    protected $table = 'expense_categories';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_property_cost' => 'boolean',
        ];
    }

    public function expense()
    {
        return $this->hasMany(Expense::class, 'expense_category_id');
    }
}
