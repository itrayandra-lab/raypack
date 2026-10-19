<?php

# === ENUM PREFIX COMPANY ===
if (!function_exists('company_prefixes')) {
    function company_prefixes(): array
    {
        return ['PT','CV','UD'];
    }
}

# === ENUM PREFIX GREETING ===
if (!function_exists('greeting_prefixes')) {
    function greeting_prefixes(): array
    {
        return ['PT','CV','UD','BU','PAK','DR.','IR.','OM','TANTE','BRO', 'PROF', 'KAK'];
    }
}


# === ENUM TYPE Sample Request ===
if (!function_exists('type_request_samples')) {
    function type_request_samples(): array
    {
        return [
            'Skincare',
            'Decorative',
            'Color cosmetic',
            'Lip Care',
            'Hair Care',
            'Personal Care',
            'Treatment',
            'Fragrance',
            'PKRT',
            'Bahan Baku',
        ];
    }
}

# === ENUM SKIN TYPE  ===
if (!function_exists('skin_types')) {
    function skin_types(): array
    {
        return [
            'Normal',
            'Dry',
            'Oily',
            'All Skin Type',
            'Sensitif'
        ];
    }
}

# === ENUM PRODUCT PURPOSED ===
if (!function_exists('product_purposeds')) {
    function product_purposeds(): array
    {
        return ['Woman','Man', 'All', 'Baby & Kids', 'Bumil & Busui'];
    }
}

# === ENUM FORM TYPES (BENTUK SEDIAAN) ===
if (!function_exists('form_types')) {
    function form_types(): array
    { 
        return [
            '2 Phase',
            'Padat',
            'Cair',
            'Cairan Kental',
            'Serbuk',
            'Serbuk Compact',
            'Krim',
            'Krim Foam',
            'Krim Gel',
            'Gel',
            'Pasta',
            'Clay',
            'Oil',
            'Jelly'
        ];
    }
}

    
# === ENUM STATUS RND CHECK) ===
if (!function_exists('rnd_checked')) {
    function rnd_checked(): array
    { 
        return [
            'pending',
            'Cancel',
            'Proses RND',
            'Selesai RND',
            'Release',
            'Proses Stabtest',
            'Selesai Stabtest',
        ];
    }
}

