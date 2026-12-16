<?php
// Laravel: a list of rules. Messages, redirect back and refilling the form are automatic.
public function rules(): array
{
    return [
        'code' => 'required|string|max:50|unique:products,code',
        'name' => 'required|string|max:250',
        'quantity' => 'required|integer|min:1|max:10000',
        'price' => 'required|numeric|min:0|max:999999.99',
        'description' => 'nullable|string',
    ];
}
