# API Formulasi - Endpoint Terpisah

## Base URL
```
http://erp_new_latest.test/api
```

## Authentication
API Key: `W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=`

---

## 1. Formulations (Data Dasar)

### GET /api/formulations
Mengambil list formulasi dengan data dasar saja (tanpa spec, approval, procedures).

**Query Parameters:**
- `key` (required): API Key
- `formula_no`: Search by formula number
- `search`: Search by formula_no atau product_name
- `status`: Filter by status
- `customer_id`: Filter by customer
- `per_page`: Jumlah per halaman (default: 15)
- `paginate`: Set 'false' untuk tanpa pagination

**Response:**
```json
{
    "success": true,
    "message": "Data formulasi berhasil diambil",
    "data": {
        "data": [
            {
                "id": 30,
                "formula_no": "LCA/0012/001/240226",
                "product_name": "TONER ACNE",
                "status": "release",
                "customer": {...},
                "sales": {...},
                "formulator": {...},
                "operator": {...},
                "details": [...]
            }
        ]
    }
}
```

**Contoh:**
```bash
GET http://erp_new_latest.test/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
GET http://erp_new_latest.test/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&formula_no=LCA/0012
```

---

### GET /api/formulations/{id}
Mengambil detail satu formulasi (data dasar saja).

**Response:**
```json
{
    "success": true,
    "message": "Data formulasi berhasil diambil",
    "data": {
        "id": 30,
        "formula_no": "LCA/0012/001/240226",
        "product_name": "TONER ACNE",
        "customer": {...},
        "details": [...]
    }
}
```

**Contoh:**
```bash
GET http://erp_new_latest.test/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## 2. Specification

### GET /api/formulations/{id}/specification
Mengambil data specification untuk formula tertentu.

**Response Success:**
```json
{
    "success": true,
    "message": "Data specification berhasil diambil",
    "data": {
        "id": 10,
        "formula_id": 30,
        "dev_rnd_date": "2026-02-24",
        "color": "pink",
        "form_types": "Cair",
        "odor": "Khas",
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
    }
}
```

**Response Not Found:**
```json
{
    "success": false,
    "message": "Specification tidak ditemukan untuk formula ini"
}
```

**Contoh:**
```bash
GET http://erp_new_latest.test/api/formulations/30/specification?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## 3. Product Approval

### GET /api/formulations/{id}/approval
Mengambil data product approval untuk formula tertentu.

**Response Success:**
```json
{
    "success": true,
    "message": "Data product approval berhasil diambil",
    "data": {
        "id": 5,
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
            "name": "PT Manufacture"
        },
        "creator": {
            "id": 1,
            "name": "Admin User"
        },
        "updater": null,
        "signoffs": [],
        "attachments": []
    }
}
```

**Response Not Found:**
```json
{
    "success": false,
    "message": "Product approval tidak ditemukan untuk formula ini"
}
```

**Contoh:**
```bash
GET http://erp_new_latest.test/api/formulations/30/approval?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## 4. Procedures

### GET /api/formulations/{id}/procedures
Mengambil data procedures untuk formula tertentu.

**Response Success:**
```json
{
    "success": true,
    "message": "Data procedures berhasil diambil",
    "data": [
        {
            "id": 1,
            "formula_id": 30,
            "phase": "A",
            "step_no": 1,
            "description": "Timbang semua bahan fase A",
            "logged_at": "2026-02-24T10:00:00.000000Z"
        },
        {
            "id": 2,
            "formula_id": 30,
            "phase": "A",
            "step_no": 2,
            "description": "Masukkan aqua ke dalam beaker glass",
            "logged_at": "2026-02-24T10:00:00.000000Z"
        }
    ]
}
```

**Response (Jika tidak ada procedures):**
```json
{
    "success": true,
    "message": "Data procedures berhasil diambil",
    "data": []
}
```

**Contoh:**
```bash
GET http://erp_new_latest.test/api/formulations/30/procedures?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## Workflow Penggunaan

### Scenario 1: Ambil semua data formula
```bash
# 1. Ambil list formulations
GET /api/formulations?key=YOUR_KEY

# 2. Pilih formula yang diinginkan (misal ID 30)
# 3. Ambil detail formula
GET /api/formulations/30?key=YOUR_KEY

# 4. Ambil specification (jika perlu)
GET /api/formulations/30/specification?key=YOUR_KEY

# 5. Ambil approval (jika perlu)
GET /api/formulations/30/approval?key=YOUR_KEY

# 6. Ambil procedures (jika perlu)
GET /api/formulations/30/procedures?key=YOUR_KEY
```

### Scenario 2: Search dan ambil specification
```bash
# 1. Search formula
GET /api/formulations?key=YOUR_KEY&search=TONER

# 2. Dari hasil, ambil specification formula tertentu
GET /api/formulations/30/specification?key=YOUR_KEY
```

---

## Error Responses

### 401 Unauthorized
```json
{
    "success": false,
    "message": "Unauthorized - Invalid API Key"
}
```

### 404 Not Found
```json
{
    "success": false,
    "message": "Data formulasi tidak ditemukan"
}
```

### 500 Server Error
```json
{
    "success": false,
    "message": "Terjadi kesalahan saat mengambil data",
    "error": "Error details"
}
```

---

## Testing dengan cURL

```bash
# List formulations
curl "http://erp_new_latest.test/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="

# Detail formulation
curl "http://erp_new_latest.test/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="

# Specification
curl "http://erp_new_latest.test/api/formulations/30/specification?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="

# Approval
curl "http://erp_new_latest.test/api/formulations/30/approval?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="

# Procedures
curl "http://erp_new_latest.test/api/formulations/30/procedures?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

---

## Summary

**Keuntungan API Terpisah:**
1. ✅ Response lebih ringan (hanya load data yang dibutuhkan)
2. ✅ Lebih fleksibel (client bisa pilih data apa yang mau diambil)
3. ✅ Lebih cepat (tidak load relasi yang tidak diperlukan)
4. ✅ Lebih jelas struktur endpoint-nya

**Endpoint List:**
- `GET /api/formulations` - List formula (data dasar)
- `GET /api/formulations/{id}` - Detail formula (data dasar)
- `GET /api/formulations/{id}/specification` - Specification saja
- `GET /api/formulations/{id}/approval` - Product approval saja
- `GET /api/formulations/{id}/procedures` - Procedures saja
