# API Formulasi - Ready to Use

## Base URL
```
https://erp.lunaray.id/api
```

## API Key
```
W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## Endpoints

### 1. List Formulations (Data Dasar)
```
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

**Dengan Search:**
```
# Search by formula number
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&formula_no=LCA/0012

# Search by product name
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER

# Filter by status
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&status=release

# Filter by customer
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&customer_id=5

# Tanpa pagination
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&paginate=false

# Custom per page
GET https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&per_page=50
```

---

### 2. Detail Formulation
```
GET https://erp.lunaray.id/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

### 3. Specification
```
GET https://erp.lunaray.id/api/formulations/30/specification?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

### 4. Product Approval
```
GET https://erp.lunaray.id/api/formulations/30/approval?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

### 5. Procedures
```
GET https://erp.lunaray.id/api/formulations/30/procedures?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=
```

---

## Query Parameters

### List Formulations
| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `key` | string | **Required** - API Key | W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ= |
| `formula_no` | string | Search by formula number | LCA/0012 |
| `search` | string | Search by formula_no or product_name | TONER |
| `status` | string | Filter: draft, checking, release, update | release |
| `customer_id` | integer | Filter by customer ID | 5 |
| `start_date` | date | Filter start date (YYYY-MM-DD) | 2026-01-01 |
| `end_date` | date | Filter end date (YYYY-MM-DD) | 2026-12-31 |
| `sort_by` | string | Sort field | created_at |
| `sort_order` | string | Sort order: asc or desc | desc |
| `per_page` | integer | Items per page | 15 |
| `paginate` | string | Set 'false' for no pagination | false |

---

## cURL Examples

### List All
```bash
curl "https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

### Search by Formula Number
```bash
curl "https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&formula_no=LCA/0012"
```

### Search by Product Name
```bash
curl "https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER"
```

### Get Detail
```bash
curl "https://erp.lunaray.id/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

### Get Specification
```bash
curl "https://erp.lunaray.id/api/formulations/30/specification?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

### Get Approval
```bash
curl "https://erp.lunaray.id/api/formulations/30/approval?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

### Get Procedures
```bash
curl "https://erp.lunaray.id/api/formulations/30/procedures?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ="
```

---

## JavaScript/Fetch Examples

### List All
```javascript
fetch('https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=')
  .then(response => response.json())
  .then(data => console.log(data));
```

### Search
```javascript
fetch('https://erp.lunaray.id/api/formulations?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=&search=TONER')
  .then(response => response.json())
  .then(data => console.log(data));
```

### Get Detail
```javascript
fetch('https://erp.lunaray.id/api/formulations/30?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=')
  .then(response => response.json())
  .then(data => console.log(data));
```

### Get Specification
```javascript
fetch('https://erp.lunaray.id/api/formulations/30/specification?key=W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=')
  .then(response => response.json())
  .then(data => console.log(data));
```

---

## Postman Collection

### Setup
1. Create new request
2. Method: GET
3. URL: `https://erp.lunaray.id/api/formulations`
4. Add Query Param:
   - Key: `key`
   - Value: `W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=`

### Or use Header
1. Go to Headers tab
2. Add header:
   - Key: `X-API-Key`
   - Value: `W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=`

---

## Response Examples

### Success Response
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
                "product_name": "TONER ACNE",
                "status": "release",
                "customer": {...},
                "details": [...]
            }
        ],
        "per_page": 15,
        "total": 29
    }
}
```

### Error Response (401)
```json
{
    "success": false,
    "message": "Unauthorized - Invalid API Key"
}
```

### Error Response (404)
```json
{
    "success": false,
    "message": "Data formulasi tidak ditemukan"
}
```

---

## Quick Reference

**Base URL:** `https://erp.lunaray.id/api`

**API Key:** `W0BFtoiPYpofqqLakODpfHqKIMb6TwXo2cQ40F8K9NQ=`

**Endpoints:**
- `GET /formulations` - List
- `GET /formulations/{id}` - Detail
- `GET /formulations/{id}/specification` - Spec
- `GET /formulations/{id}/approval` - Approval
- `GET /formulations/{id}/procedures` - Procedures

**Search:**
- `?formula_no=LCA/0012` - By formula number
- `?search=TONER` - By name or number
- `?status=release` - By status
- `?customer_id=5` - By customer
