# Production Management System – User Manual

## Table of Contents
1. [Introduction](#introduction)  
   1.1 [System Overview](#system-overview)  
   1.2 [Who Should Use This Manual](#who-should-use-this-manual)  
   1.3 [System Features](#system-features)  
2. [Getting Started](#getting-started)  
   2.1 [Accessing the System](#accessing-the-system)  
   2.2 [Understanding the Homepage](#understanding-the-homepage)  
   2.3 [Navigation Basics](#navigation-basics)  
3. [Product Management](#product-management)  
   3.1 [Viewing Products](#viewing-products)  
   3.2 [Adding a New Product](#adding-a-new-product)  
   3.3 [Updating Product Information](#updating-product-information)  
   3.4 [Product Formula & Dashboard](#product-formula--dashboard)  
   3.5 [Product Status & History](#product-status--history)  
   3.6 [Searching Products](#searching-products)  
   3.7 [Deleting a Product](#deleting-a-product)  
4. [Raw Material Management](#raw-material-management)  
   4.1 [Viewing Raw Materials](#viewing-raw-materials)  
   4.2 [Adding a New Raw Material](#adding-a-new-raw-material)  
   4.3 [Updating Raw Material Information](#updating-raw-material-information)  
   4.4 [Stock Tracking](#stock-tracking)  
   4.5 [Supply Status](#supply-status)  
   4.6 [Deleting a Raw Material](#deleting-a-raw-material)  
5. [Supplier Management](#supplier-management)  
   5.1 [Viewing Suppliers](#viewing-suppliers)  
   5.2 [Adding a New Supplier](#adding-a-new-supplier)  
   5.3 [Updating Supplier Information](#updating-supplier-information)  
   5.4 [Recording New Supply](#recording-new-supply)  
   5.5 [Supply Status](#supply-status-1)  
   5.6 [Searching Suppliers](#searching-suppliers)  
   5.7 [Deleting a Supplier](#deleting-a-supplier)  
6. [Production Operations](#production-operations)  
   6.1 [Understanding Production Records](#understanding-production-records)  
   6.2 [Recording a Production Batch](#recording-a-production-batch)  
7. [Reports and Analytics](#reports-and-analytics)  
8. [Troubleshooting](#troubleshooting)  

---

## Introduction

### System Overview
The **Production Management System** is a web-based tool that helps manufacturing businesses efficiently manage:  

- Products  
- Raw materials  
- Suppliers  
- Production batches  
- Inventory levels  

All data is stored securely in a central database and is accessible from any connected computer.

### Who Should Use This Manual
This manual is intended for:  

- Production Managers  
- Warehouse Supervisors  
- Purchasing Officers  
- Inventory Clerks  
- Quality Control Staff  
- Production Planners  
- Operations Managers  

### System Features
- Product catalogue management  
- Raw material inventory tracking  
- Supplier management  
- Recipe (Bill of Materials) management  
- Material delivery recording  
- Production batch tracking  
- Automatic inventory updates  
- Comprehensive reports and analytics  

---

## Getting Started

### Accessing the System
1. Ensure **XAMPP** is installed and **Apache** & **MySQL** are running.  
2. Open your browser (Chrome, Firefox, Safari, Edge).  
3. Enter the system URL (e.g., `http://localhost/ffenterprise`).  

> **Note:** The system will not work if Apache or MySQL are not running.

---

### Understanding the Homepage
**Sections:**  

**Header** – Quick access to modules: Product, Raw Material, Supplier, Production  

**System Overview** – Displays key statistics:

| Metric | Description |
|--------|-------------|
| Total Products | Number of product types |
| Total Low Stock Items | Products below minimum stock |
| Total Suppliers | Number of suppliers |
| Total Raw Materials | Number of raw materials |

**Quick Actions:**  
- View Product  
- Add Product  
- View Raw Material  
- View Supplier  
- Production Status  
- Product Formula  

**Recent Products:**  
- Product name  
- Production date  
- Quantity  
- Price  

---

### Navigation Basics
**Modules Access:** Click header buttons.  

**Common Buttons:**

| Button | Action |
|--------|--------|
| Add New / Create | Add new record |
| Update | Edit record |
| Delete | Remove record |
| Save | Confirm changes |
| Cancel | Discard changes |
| Search | Filter or find records |

---

## Product Management

### Viewing Products
1. Click **Product** in the header.  
2. The list displays:

| Column | Description |
|--------|-------------|
| Product Code | System-generated ID |
| Product Name | Name of product |
| Quantity | Current stock |
| Price | Unit price |
| Action | Update / Delete |

**Stock Level Colors:**  
- Green = Adequate  
- Yellow = Low  
- Red = Critical  

---

### Adding a New Product
1. Click **Add New Product**.  
2. Fill the form:  
   - Product Name*  
   - Unit Price* (RM)  
   - Initial Quantity*  
3. Click **Save**.  

**Alerts:**  
- “Product name cannot be empty”  
- “Price must be greater than zero”  
- “Quantity must be zero or greater”  

**Success:** “Product Added”

---

### Updating Product Information
1. Click **Update (✏️)** next to a product.  
2. Modify Product Name or Price.  
3. Click **Save Changes**.  

> Product Code cannot be changed. Quantity is updated automatically via production.

---

### Product Formula & Dashboard
1. Click **Formula Dashboard**.  
2. View raw materials required for the product.  
3. Add/Update Formula:  
   - Select product  
   - Select raw material  
   - Enter quantity per unit  
   - Click **Add to Formula**

| Column | Description |
|--------|-------------|
| Raw Material | Name of material |
| Needed per Unit | Quantity per product unit |
| Current Stock | Available stock |
| Max Production | Max units producible |
| Action | Delete raw material |

---

### Product Status & History
- Click **Product Status**  
- Displays: Quantity produced, production date

---

### Searching Products
**Quick Search:** Product Code / Name  

**Advanced Filter:** Filter by Code, Name, Production ID, Date range  

---

### Deleting a Product
1. Click **Delete (🗑)**  
2. Confirm: “Delete Product? This cannot be undone.”  

> Only delete products no longer needed. Consider marking inactive instead.

---

## Raw Material Management

### Viewing Raw Materials
- Click **Raw Materials**  
- Columns: Code, Name, Type, Description, Update/Delete  

---

### Adding a New Raw Material
1. Click **Add New Material**  
2. Fill form: Name*, Type*, Description*, Unit of Measurement*  
3. Click **Register Material**  

**Success:** “Raw Material Added”

---

### Updating Raw Material Information
- Click **Update**  
- Modify Name, Type, Description  
- Click **Update Material**  

> Code & unit cannot be changed. Changes reflect in recipes.

---

### Stock Tracking
- Click **Stock Tracking**  
- Displays: Material Name, Supplied, Used, Balance  
- Filter / Sort by stock levels  

---

### Supply Status
- Click **Supply Status**  
- Filter by date / search by supplier  
- Shows supplier, delivery dates, quantity supplied  

---

### Deleting a Raw Material
- If not used → confirm deletion  
- If used → cannot delete until dependencies removed  

---

## Supplier Management

### Viewing Suppliers
- Click **Suppliers**  
- Columns: Code, Name, Type, Phone, Address, Update/Delete  

---

### Adding a New Supplier
1. Click **Add New Supplier**  
2. Fill form: Name*, Address*, Phone*, Type*  
3. Click **Register Supplier**  

**Success:** “Registration Successful”

---

### Updating Supplier Information
- Click **Update**  
- Modify Name, Address, Phone, Type  
- Click **Update Supplier**  

---

### Recording New Supply
1. Click **New Supply**  
2. Select Supplier, Raw Material, Quantity  
3. Click **Save**  

**Success:** “Supply Record Successfully”

---

### Supply Status
- Same as raw material supply status  

---

### Searching Suppliers
- Quick search by Name or Code  

---

### Deleting a Supplier
- If no delivery → delete  
- If deliveries exist → cannot delete; mark as inactive  

---

## Production Operations

### Understanding Production Records
- Each record shows: Product, Quantity, Date, Materials consumed  
- Automatically updates inventory  

---

### Recording a Production Batch
1. Click **Production**  
2. Select product (with formula)  
3. Enter quantity  
4. Click **Start Production**  

**Success:** “Production Completed”  

> Recent production history shows product name, quantity, price, date.

---

## Reports and Analytics
- Generate reports for: Product inventory, Raw materials, Supplier deliveries, Production batches  
- Export: PDF / Excel  

---

## Troubleshooting
- **Cannot access system:** Ensure Apache & MySQL are running  
- **Data not updating:** Refresh page / clear cache  
- **Cannot delete product/raw material/supplier:** Check dependencies
