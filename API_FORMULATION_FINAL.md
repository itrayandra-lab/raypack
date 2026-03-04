# API Formulasi - Dokumentasi Final

## Base URL
```
http://your-domain.com/api
```

## Authentication
Semua endpoint memerlukan API Key:
- **Query parameter**: `?key=YOUR_API_KEY`
- **Header**: `X-API-Key: YOUR_API_KEY`

**API Key**: `W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=`

---

## Endpoints

### 1. Get All Formulations (List)
Mengambil daftar formulasi dengan filter dan pagination.

**Endpoint:** `GET /api/formulations`

**Query Parameters:**

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| `key` | string | **Yes** | - | API Key untuk autentikasi |
| `formula_no` | string | No | - | Search berdasarkan nomor formulasi (partial match) |
| `search` | string | No | - | Search di formula_no atau product_name |
| `status` | string | No | - | Filter: draft, checking, release, update |
| `customer_id` | integer | No | - | Filter berdasarkan ID customer |
| `start_date` | date | No | - | Filter tanggal mulai (YYYY-MM-DD) |
| `end_date` | date | No | - | Filter tanggal akhir (YYYY-MM-DD) |
| `sort_by` | string | No | created_at | Field untuk sorting |
| `sort_order` | string | No | desc | asc atau desc |
| `per_page` | integer | No | 15 | Jumlah data per halaman |
| `paginate` | string | No | true | Set 'false' untuk tanpa pagination |
| `spec` | string | No | false | Set 'true' untuk load specification |
| `specification` | string | No | false | Alias untuk spec |
| `approval` | string | No | false | Set 'true' untuk load product approval |
| `product_approval` | string | No | false | Alias untuk approval |
| `procedures` | string | No | false | Set 'true' untuk load procedures |
| `include_all` | string | No | false | Set 'true' untuk load semua relasi |

**Default Relations (Selalu di-load):**
- Sample Request
- Customer
- Sales
- Formulator
- Operator
- Details (dengan ingredient_master, supplier, ingredient_function, ingredient_inci_map)

**Optional Relations (Load jika parameter = 'true'):**
- Specification (dengan packaging_type) - parameter: `spec=true` atau `specification=true`
- Product Approval (dengan manufacture, creator, updater) - parameter: `approval=true` atau `product_approval=true`
- Procedures - parameter: `procedures=true`

**Contoh Request:**

```bash
# Basic request
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=

# Search by formula number
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&formula_no=LCA/0012

# Search by formula number or product name
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER

# With specification
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&spec=true

# With approval
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&approval=true

# With procedures
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&procedures=true

# With all optional relations
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&include_all=true

# Combined: search + spec + approval + procedures
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER&spec=true&approval=true&procedures=true

# Filter by status
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&status=release

# Without pagination
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&paginate=false

# Custom per page
GET /api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&per_page=50
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Data formulasi berhasil diambil",
    "data": {
        "current_page": 1,
        "data": [
            {
                "id": 30,
                "formula_no": "LCA/0012/001/240226",
                "trial_no": "1",
                "product_name": "TONER ACNE",
                "status": "release",
                "customer": {...},
                "details": [...],
                "specification": {...},  // Jika spec=true
                "product_approval": {...},  // Jika approval=true
                "procedures": [...]  // Jika procedures=true
            }
        ],
        "per_page": 15,
        "total": 29
    }
}
```

---

### 2. Get Single Formulation (Detail)
Mengambil detail lengkap satu formulasi berdasarkan ID.

**Endpoint:** `GET /api/formulations/{id}`

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `key` | string | **Yes** | API Key untuk autentikasi |

**Relations (Semua di-load otomatis):**
- Sample Request
- Customer
- Sales
- Formulator
- Operator
- Creator
- Updater
- Details (dengan ingredient_master, supplier, ingredient_function, ingredient_inci_map)
- Procedures
- Specification (dengan packaging_type)
- Product Approval (dengan manufacture, creator, updater, signoffs, attachments)
- Delivery Items
- BPOM Products
- Purchase Order Items

**Contoh Request:**
```bash
GET /api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

**Response Success (200):**
```json
{
    "success": true,
    "message": "Data formulasi berhasil diambil",
    "data": {
        "id": 30,
        "formula_no": "LCA/0012/001/240226",
        "trial_no": "1",
        "sequence_no": 12,
        "trial_date": "2026-02-24",
        "sample_request_id": 12,
        "customer_id": 5,
        "product_name": "TONER ACNE",
        "sales_id": 1,
        "formulator_id": 3,
        "operator_id": 4,
        "netto": "100.000",
        "unit": "gram",
        "total_percentage": "100.000",
        "status": "release",
        "notes": null,
        "created_by": 1,
        "updated_by": 1,
        "created_at": "2026-02-24T10:00:00.000000Z",
        "updated_at": "2026-02-24T10:00:00.000000Z",
        
        "sample_request": {
            "id": 12,
            "request_no": "SR/2026/02/0012"
        },
        
        "customer": {
            "id": 5,
            "name": "Customer Name"
        },
        
        "sales": {
            "id": 1,
            "name": "Sales Company"
        },
        
        "formulator": {
            "id": 3,
            "name": "Formulator Name"
        },
        
        "operator": {
            "id": 4,
            "name": "Operator Name"
        },
        
        "creator": {
            "id": 1,
            "name": "Creator Name"
        },
        
        "updater": {
            "id": 1,
            "name": "Updater Name"
        },
        
        "details": [
            {
                "id": 585,
                "formula_id": 30,
                "phase": "A",
                "ingredient_master_id": 56,
                "ingredient_inci_map_id": null,
                "supplier_id": 9,
                "function_id": 8,
                "percentage": "20.000",
                "quantity_weighted": "20.000",
                "note_change": null,
                "logged_at": "2026-02-24T10:00:00.000000Z",
                
                "ingredient_master": {
                    "id": 56,
                    "name": "AQUA",
                    "cas_number": "7732-18-5",
                    "usage_percentage": "100",
                    "dosage_form": "Cair"
                },
                
                "ingredient_inci_map": null,
                
                "supplier": {
                    "id": 9,
                    "prefix": "PT",
                    "supplier_name": "Supplier Name",
                    "supplier_code": "SUP001",
                    "phone": "08123456789",
                    "email": "supplier@email.com"
                },
                
                "ingredient_function": {
                    "id": 8,
                    "function_name": "Solvent",
                    "function_code": "SOLV",
                    "description": "Pelarut"
                }
            }
        ],
        
        "procedures": [
            {
                "id": 1,
                "formula_id": 30,
                "phase": "A",
                "step_no": 1,
                "description": "Timbang semua bahan fase A",
                "logged_at": "2026-02-24T10:00:00.000000Z"
            }
        ],
        
        "specification": {
            "id": 5,
            "formula_id": 30,
            "dev_rnd_date": "2026-02-24",
            "color": "pink",
            "form_types": "Cair",
            "odor": "Khas",
            "packaging_type_id": 1,
            "homogeneity": "Homogen",
            "ph_standard": "5.0-6.0",
            "ph_result": "5.5",
            "viscosity_standard_rotor": "Spindle 4",
            "viscosity_result_rotor": "Spindle 4",
            "revs_standard": "20",
            "revs_result": "20",
            "range_standard": "1000-2000",
            "range_result": "1500",
            "density_standard": "1.0-1.1",
            "density_result": "1.05",
            "status": "FINISH",
            "note": null,
            
            "packaging_type": {
                "id": 1,
                "name": "Botol Pump 100ml"
            }
        },
        
        "product_approval": {
            "id": 1,
            "approval_no": "PA/2026/02/0001",
            "approval_date": "2026-02-25",
            "formula_id": 30,
            "manufacture_id": 1,
            "application": "Toner untuk kulit berjerawat",
            "other_notes": null,
            "status": "draft",
            "created_by": 1,
            "updated_by": null,
            
            "manufacture": {
                "id": 1,
                "name": "Manufacture Company"
            },
            
            "creator": {
                "id": 1,
                "name": "Creator Name"
            },
            
            "updater": null,
            
            "signoffs": [],
            
            "attachments": []
        },
        
        "delivery_items": [],
        "bpom_products": [],
        "purchase_order_items": []
    }
}
```

**Response Not Found (404):**
```json
{
    "success": false,
    "message": "Data formulasi tidak ditemukan"
}
```

---

## Error Responses

### Unauthorized (401)
```json
{
    "success": false,
    "message": "Unauthorized - Invalid API Key"
}
```

### Server Error (500)
```json
{
    "success": false,
    "message": "Terjadi kesalahan saat mengambil data",
    "error": "Error message details"
}
```

---

## Testing dengan cURL

### Search by Formula Number
```bash
curl -X GET "http://your-domain.com/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&formula_no=LCA/0012"
```

### Search by Product Name
```bash
curl -X GET "http://your-domain.com/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER"
```

### With Specification
```bash
curl -X GET "http://your-domain.com/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&spec=true"
```

### With Product Approval
```bash
curl -X GET "http://your-domain.com/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&approval=true"
```

### With All Relations
```bash
curl -X GET "http://your-domain.com/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&include_all=true"
```

### Get Single Formulation
```bash
curl -X GET "http://your-domain.com/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

### With Header Authentication
```bash
curl -X GET "http://your-domain.com/api/formulations" \
  -H "X-API-Key: W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

---

## Summary

### Fitur Utama:
1. ✅ Authentication dengan API Key
2. ✅ Search berdasarkan formula_no
3. ✅ Search berdasarkan product_name
4. ✅ Filter by status, customer, date range
5. ✅ Pagination & sorting
6. ✅ Optional relations (spec, approval, procedures)
7. ✅ Detail view dengan semua relasi lengkap
8. ✅ Nested relations (packaging_type, manufacture, creator, etc.)

### Parameter Penting:
- `formula_no`: Search nomor formulasi
- `search`: Search di formula_no atau product_name
- `spec=true`: Load specification
- `approval=true`: Load product approval
- `procedures=true`: Load procedures
- `include_all=true`: Load semua relasi sekaligus
