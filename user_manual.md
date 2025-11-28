# Production Management System - User Manual

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Getting Started](#2-getting-started)
3. [Product Management](#3-product-management)
4. [Raw Material Management](#4-raw-material-management)
5. [Supplier Management](#5-supplier-management)
6. [Production Operations](#6-production-operations)
7. [Troubleshooting](#7-troubleshooting)
8. [Appendices](#8-appendices)

---

## 1. Introduction

### 1.1 System Overview

The **Production Management System** is a web-based application designed to help manufacturing businesses streamline and manage their daily operations. It allows users to efficiently track and manage products, raw materials, suppliers, production processes, and inventory levels in real time.

All information is stored securely in a central database and can be accessed from any computer with an internet connection.

### 1.2 Who Should Use This Manual

This manual is intended for all personnel involved in production and inventory operations, including:

| Role | Responsibilities |
|------|-----------------|
| **Production Managers** | Oversee production operations and monitor output |
| **Warehouse Supervisors** | Manage inventory and coordinate storage |
| **Purchasing Officers** | Handle supplier relationships and procurement |
| **Inventory Clerks** | Update and maintain inventory records |
| **Quality Control Staff** | Review production quality and standards |
| **Production Planners** | Schedule production and plan resources |
| **Operations Managers** | Monitor overall system performance |

### 1.3 System Features

**Core Functionality:**
- ✓ Product catalogue management
- ✓ Raw material inventory tracking
- ✓ Supplier information management
- ✓ Production recipe (Bill of Materials) management
- ✓ Material delivery recording
- ✓ Production batch tracking
- ✓ Automatic inventory updates
- ✓ Comprehensive reports and analytics

---

## 2. Getting Started

### 2.1 Accessing the System

Before using the system, make sure your computer has **XAMPP installed** and that both **Apache and MySQL services are running**.

**Steps to Access the Website:**

| Step | Action |
|------|--------|
| **1** | Open the XAMPP Control Panel |
| **2** | Start **Apache** service |
| **3** | Start **MySQL** service |
| **4** | Open your web browser (Chrome, Firefox, Safari, or Edge) |
| **5** | Enter the system URL: `http://localhost/ffenterprise` |
| **6** | The homepage will open |

**⚠️ Important Notes:**
- The system will not function if Apache or MySQL are not running
- Keep your computer connected to the local server while using the system

### 2.2 Understanding the Homepage

The homepage provides a snapshot of key system information and quick access to important functions.

#### **Header Section**

At the top of the page, there is a header with buttons for:

| Button | Function |
|--------|----------|
| **Product** | Opens the product page |
| **Raw Material** | Opens the raw material page |
| **Supplier** | Opens the supplier page |
| **Production** | Opens the production page |

These buttons allow users to quickly access each main module.

#### **System Overview Section**

Below the header, the System Overview section displays key statistics:

| Statistic | Description |
|-----------|-------------|
| **Total Products** | Number of different product types in the system |
| **Total Low Stock Items** | Number of product types below the minimum stock level |
| **Total Suppliers** | Number of suppliers in the system |
| **Total Raw Materials** | Number of different raw material types |

This section gives users a quick overview of inventory and supplier status.

#### **Quick Actions Section**

Below the System Overview, the Quick Action section provides shortcut buttons for frequent tasks:

| Button | Function |
|--------|----------|
| **View Product** | Displays all products |
| **Add Product** | Opens the form to add a new product |
| **View Raw Material** | Displays all raw materials |
| **View Supplier** | Displays all suppliers |
| **Production Status** | Displays the progress and results of recent production batches |
| **Product Formula** | Displays the recipe (Bill of Materials) for each product |

These buttons allow users to perform common tasks quickly from the homepage.

#### **Recent Products Section**

At the bottom of the homepage, the Recent Products section lists the most recently produced products. Each entry typically includes:
- Product name
- Production date
- Quantity produced
- Price

This section helps users monitor recent production activities at a glance.

### 2.3 Navigation Basics

#### **Accessing Modules**

Click the header buttons at the top of the homepage to open each module:
- **Product** – Manage products
- **Raw Material** – Manage raw materials
- **Supplier** – Manage suppliers
- **Production** – Opens a form to select a product to produce and record production details

#### **Common Buttons and Actions**

| Button | Function |
|--------|----------|
| **Add New / Create** | Opens a form to add new records |
| **Update** | Opens a form to modify existing records |
| **Delete** | Removes records (with confirmation) |
| **Save** | Confirms and stores your changes |
| **Cancel** | Discards changes and returns to the previous view |
| **Search** | Finds specific records or filters lists |

---

## 3. Product Management

### 3.1 Viewing Products

**To view all products:**
1. Click the **"Product"** button in the header
2. The product list appears

**What You'll See:**

| Column | Description |
|--------|-------------|
| **Product Code** | Unique identifier |
| **Product Name** | Name of the product |
| **Quantity** | Current stock level |
| **Price** | Unit price (RM) |
| **Action Buttons** | Update/Delete options |

**Visual Stock Indicators:**

| Color | Stock Status |
|-------|--------------|
| 🟢 **Green** | Adequate stock |
| 🟡 **Yellow** | Low stock |
| 🔴 **Red** | Critical stock |

**List Features:**
- Search box at the top for quick filtering
- Sortable columns
- Clear product information display

### 3.2 Adding a New Product

**Step-by-Step Instructions:**

**Step 1: Open Add Product Form**
1. Click the **"Add New Product"** button

**Step 2: Fill in the Product Information**

| Field | Description | Required |
|-------|-------------|----------|
| **Product Code** | Auto-filled by the system | ✓ |
| **Product Name** | Name of the product (e.g., Mushroom Pizza) | ✓ |
| **Unit Price** | Selling price in RM (e.g., 38.90) | ✓ |
| **Initial Quantity** | Starting stock quantity | ✓ |

*Required fields are marked with an asterisk (*)*

**Step 3: Save the Product**
- Click **Save**

**What Happens Next:**
- The system validates your input
- If successful, a message appears: **"Product Added"**
- The new product appears in the list
- You are redirected to the product list page

**Validation Alerts:**

| Error Message | Solution |
|---------------|----------|
| "Product name cannot be empty" | Enter a valid name |
| "Price must be greater than zero" | Enter a valid price |
| "Quantity must be zero or greater" | Enter a valid initial quantity |

### 3.3 Updating Product Information

**Step-by-Step Instructions:**

| Step | Action |
|------|--------|
| **1** | Locate the product in the product list |
| **2** | Click the **"Update"** button (✏️ pencil icon) next to the product |
| **3** | The edit form appears with current information pre-filled |
| **4** | Modify the fields: Product Name or Price |
| **5** | Click **Save Changes** |

**Important Notes:**
- ⚠️ **Product Code** cannot be changed (it's the unique identifier)
- ⚠️ **Quantity** is automatically managed by production - do not edit manually

**What Happens Next:**
- The product information is updated
- Confirmation message: **"Product Updated"**
- Updated details appear in the product list with a timestamp

**To discard changes:** Click **Back**

### 3.4 Formula Dashboard

**Purpose:** View the recipe (Bill of Materials) for a product

**To access:**
1. Click the **Formula Dashboard** button in the product list

**What You'll See:**

| Information Displayed |
|-----------------------|
| Lists all raw materials used in the product |
| Displays required quantities for production |
| Shows current stock levels |
| Calculates maximum production capacity |

**Navigation:**
- Press **Back to Product** to return to the product list

### 3.5 Product Status

**Purpose:** View the production history of a product

**To access:**
1. Click the **Product Status** button in the product list

**What You'll See:**

| Information Displayed |
|-----------------------|
| All production batches made |
| Quantity produced per batch |
| Production dates and times |
| Historical production data |

### 3.6 Product Formula

The Product Formula feature is available on the homepage. It allows users to create or modify a product's recipe (Bill of Materials).

**To access:**
1. From homepage, click **Product Formula** in Quick Actions section

**Steps to Create/Modify Formula:**

| Step | Action |
|------|--------|
| **1** | Select the product you want to update from dropdown |
| **2** | Choose a raw material from the dropdown |
| **3** | Enter the quantity needed per unit (in grams) |
| **4** | Click **Add to Formula** to include it in the formula table |

**Formula Table Display:**

| Column | Description |
|--------|-------------|
| **Raw Material** | Name of the material used |
| **Needed per Unit** | Quantity required for one unit (grams) |
| **Current Stock** | Available stock for that material |
| **Max Production** | Maximum units that can be produced with current stock |
| **Action** | Delete button to remove material from formula |

**Important Notes:**
- ✓ Deleting a raw material is only possible from the formula table
- ✓ Changes are reflected immediately after adding or deleting raw materials

**Navigation:**
- Click **Start Production Process** to go to the Production page

### 3.7 Searching for Products

#### **Option 1: Quick Search**

**How to use:**
1. Type in the search box at the top of the product list
2. Results update automatically as you type

**Can search by:**
- Product code
- Product name (partial matches allowed)

#### **Option 2: Advanced Filter**

*Available only in the Product Status dashboard*

**Filter options:**

| Filter Type | Description |
|-------------|-------------|
| **Product Code** | Filter by specific product code |
| **Product Name** | Filter by product name |
| **Production ID** | Filter by production batch ID |
| **Production Date** | Filter by date range (from/to) |

**How to use:**
1. Click **Filters** to view filter options
2. Enter your filter criteria
3. Results display based on filters
4. Click **Clear** to reset filters

### 3.8 Deleting a Product

**Step-by-Step Instructions:**

| Step | Action |
|------|--------|
| **1** | Click the **"Delete"** button (🗑️ trash icon) next to the product |
| **2** | A confirmation dialogue appears |
| **3** | Choose your action |

**Confirmation Dialogue:**

```
⚠️ Delete Product?

This action cannot be undone.
The product will be permanently removed from your inventory.

[Cancel]  [Yes, Delete It]
```

**Options:**

| Button | Result |
|--------|--------|
| **Yes, Delete It** | Product is removed from the system |
| **Cancel** | Product is kept, no changes made |

**What Happens Next (if deleted):**
- The product is removed from the system
- All related recipes are deleted
- All production records are deleted
- Confirmation message: **"Product Deleted"**

**⚠️ Warning:**
- Only delete products that are no longer needed
- Consider marking as inactive instead of deleting

---

## 4. Raw Material Management

### 4.1 Viewing Raw Materials

**To access raw materials:**
1. Click the **"Raw Materials"** button in the header
2. The raw material list displays

**What You'll See:**

| Column | Description |
|--------|-------------|
| **Material Code** | Unique identifier |
| **Material Name** | Name of the material |
| **Type** | Category of material |
| **Description** | Material specifications |
| **Action Buttons** | Update/Delete/Status options |

**List Features:**
- Search box at the top for filtering materials
- Sortable columns
- Clear material information display

### 4.2 Adding a New Raw Material

**Step-by-Step Instructions:**

**Step 1: Open Add Material Form**
1. Click the **"Add New Material"** button

**Step 2: Complete the Form**

| Field | Description | Required |
|-------|-------------|----------|
| **Raw Material Code** | Auto-generated by the system | ✓ |
| **Material Name** | Enter material name (e.g., Cinnamon Powder) | ✓ |
| **Material Type** | Select from dropdown | ✓ |
| **Description** | Enter specifications (e.g., Ground cinnamon for baking) | ✓ |
| **Unit of Measurement** | Select from dropdown | ✓ |

**Material Type Options:**
- Grain
- Dairy
- Meat
- Vegetable
- Fruit
- Spice
- Herb
- Condiment
- Oil
- Baking
- Sweetener
- Seafood
- Nuts
- Seeds

**Unit of Measurement Options:**
- kg (kilograms)
- liter (for liquids)
- dozen (for eggs)
- pieces (individual items)
- grams
- ml (milliliters)
- box
- bag
- units

**Step 3: Save the Material**
- Click **Register Material**

**What Happens Next:**
- The system validates your entry
- Success message: **"Raw Material Added"**
- The new material appears in the list
- Ready for use in recipes

**Error Messages:**

| Error | Solution |
|-------|----------|
| "Material name cannot be empty" | Enter a valid name |
| "Please select a material type" | Choose from dropdown |
| "Description cannot be empty" | Add material description |

### 4.3 Updating Raw Material Information

**Step-by-Step Instructions:**

| Step | Action |
|------|--------|
| **1** | Find the material in the list |
| **2** | Click **Update** next to the material |
| **3** | Modify the fields as needed |
| **4** | Click **Update Material** |

**Editable Fields:**
- Material Name
- Material Type
- Description

**Non-Editable Fields:**
- Raw Material Code
- Unit of Measurement

**What Happens Next:**
- Material information is updated
- Confirmation message appears
- All recipes using this material automatically reflect the updated information

**⚠️ Warning:**
Review recipes after updating the material type or name to ensure consistency.

### 4.4 Stock Tracking

**To access:**
1. Click the **Stock Tracking** button for a material

**Filter and Sort Options:**

| Feature | Options |
|---------|---------|
| **Search** | By material name |
| **Filter** | By stock level (dropdown) |
| **Sort** | Material Name, Supplied, Used, or Balance |
| **Order** | Ascending or descending |

**What You'll See - Stock Information:**

| Column | Description |
|--------|-------------|
| **Material Name** | Name of the raw material |
| **Supplied** | Total quantity received from suppliers |
| **Used** | Total quantity consumed in production |
| **Balance** | Remaining stock (Supplied - Used) |

### 4.5 Supply Status

**To access:**
1. Click the **Supply Status** button for a material

**Filter Options:**

| Filter Type | Description |
|-------------|-------------|
| **Date Range** | Filter by date (from/to) |
| **Supplier** | Search by supplier name |

**What You'll See - Supply Information:**

| Column | Description |
|--------|-------------|
| **Supplier Name** | Who supplied the material |
| **Dates Supplied** | Delivery dates |
| **Raw Material** | Name of the material supplied |
| **Quantity Supplied** | Amount delivered |

### 4.6 Deleting a Raw Material

**Step-by-Step Instructions:**

**Step 1:**
- Click **Delete** next to the material

**Step 2:**
- System checks if the material is in use

**Scenario A: Material Not Used**

| Action | Result |
|--------|--------|
| Confirmation dialogue appears | Shows delete warning |
| Click **Yes, Delete It** | Material is removed |
| Material deleted immediately | Confirmation message displays |

**Scenario B: Material In Use**

**Warning Message:**
```
⚠️ Cannot delete raw material

Cannot delete raw material due to existing supply or production records.
Please handle related data first.

[Cancel]
```

**Result:**
- Material cannot be deleted until all dependencies are removed
- Click **Cancel** to keep the material

---

## 5. Supplier Management

### 5.1 Viewing Suppliers

**To access suppliers:**
1. Click the **"Suppliers"** button in the header
2. The supplier list displays

**What You'll See:**

| Column | Description |
|--------|-------------|
| **Supplier Code** | Unique identifier |
| **Supplier Name** | Company name |
| **Supplier Type** | Category (International/Regional/Local) |
| **Phone Number** | Contact number |
| **Address** | Business location |
| **Action Buttons** | Update/Delete options |

**List Features:**
- Search suppliers by name or code
- Sortable columns

### 5.2 Adding a New Supplier

**Step-by-Step Instructions:**

**Step 1:**
- Click **"Add New Supplier"**

**Step 2: Fill in the Form**

| Field | Description | Required |
|-------|-------------|----------|
| **Supplier Code** | Auto-generated by system | ✓ |
| **Supplier Name** | Company name | ✓ |
| **Address** | Full business address | ✓ |
| **Phone Number** | Contact number | ✓ |
| **Supplier Type** | International / Regional / Local | ✓ |

**Step 3:**
- Click **Register Supplier**

**What Happens Next:**
- Supplier is added to the directory
- Success message: **"Registration successful"**
- Supplier appears in dropdown lists for deliveries

### 5.3 Updating Supplier Information

**Step-by-Step Instructions:**

| Step | Action |
|------|--------|
| **1** | Click **Update** next to the supplier |
| **2** | Modify the fields as needed |
| **3** | Click **Update Supplier** |

**Editable Fields:**
- Supplier Name
- Address
- Phone Number
- Supplier Type

**Non-Editable Field:**
- Supplier Code

**What Happens Next:**
- Supplier information is updated
- All delivery records maintain the link to this supplier
- Confirmation message appears

### 5.4 New Supply

**To record a new delivery:**
1. Click the **New Supply** button in the supplier list

**Fill in the Form:**

| Field | Action |
|-------|--------|
| **Select Supplier** | Choose from the supplier dropdown |
| **Select Raw Material** | Choose the material supplied |
| **Enter Quantity** | Input the amount delivered |

**Save the Record:**
- Click **Save**

**What Happens Next:**
- The supply record is saved
- The stock of raw materials is updated automatically
- Confirmation message: **"Supply Record Successfully"**

### 5.5 Supply Status

**To view supply history:**
1. Click the **Supply Status** button

**Filter Options:**

| Filter | Description |
|--------|-------------|
| **Date Range** | Filter by date (from/to) |
| **Supplier Name** | Search by supplier |

**What You'll See:**

| Column | Description |
|--------|-------------|
| **Supplier Name** | Who supplied the material |
| **Dates Supplied** | Delivery dates |
| **Raw Material** | Name of material supplied |
| **Quantity Supplied** | Amount delivered |

### 5.6 Searching Suppliers

**Quick Search:**
- Type in the search box
- Search works for:
  - Supplier name
  - Supplier code

Results update automatically as you type.

### 5.7 Deleting a Supplier

**Step-by-Step Instructions:**

**Step 1:**
- Click **Delete** next to the supplier

**Step 2:**
- System checks for delivery records

**Scenario A: No Deliveries Exist**

| Action | Result |
|--------|--------|
| Confirmation dialogue appears | Shows delete warning |
| Click **Yes, Delete It** | Supplier is removed |
| Supplier deleted immediately | Confirmation message displays |

**Scenario B: Deliveries Exist**

**Warning Message:**
```
⚠️ Cannot delete supplier

Cannot delete supplier due to existing supply records.
Please handle related data first.

[Cancel]
```

**Important Notes:**
- Suppliers with delivery records cannot be deleted to maintain audit trail
- **Best practice:** Mark suppliers as inactive instead of deleting

---

## 6. Production Operations

### 6.1 Understanding Production Records

A production record documents when products are manufactured.

**Each record includes:**
- What was produced (product)
- How much was produced (quantity)
- When it was produced (date/time)
- What materials were consumed

**Recording production automatically:**
- ✓ Updates product stock levels
- ✓ Tracks material consumption
- ✓ Maintains production history

### 6.2 Recording a Production Batch

**Step-by-Step Instructions:**

| Step | Action |
|------|--------|
| **1** | Click **"Production"** in the header |
| **2** | The Production Form appears |
| **3** | Select the **Product** from the dropdown |
| **4** | Enter the **Quantity to be Produced** |
| **5** | Scroll to bottom to see recent production history (if available) |
| **6** | Click **Start Production** |

**Important Note:**
- Only products with formulas can be produced
- Product must have configured recipe (Bill of Materials)

**What Happens Next:**
- Production is recorded in the system
- Product stock quantity is **automatically updated**
- Success message appears: **"Production Completed"**
- New batch appears in Recent Production History (if visible)

**Recent Production History Display:**

| Information Shown |
|-------------------|
| Product Name |
| Quantity Produced |
| Price |
| Production Date |

---

## 7. Troubleshooting

### 7.1 Common Issues and Solutions

#### **Issue: Cannot Access System**

| Problem | Solution |
|---------|----------|
| Page won't load | Check if Apache is running in XAMPP |
| Database connection error | Verify MySQL service is running |
| Blank screen appears | Clear browser cache and refresh |

#### **Issue: Cannot Add Product/Material/Supplier**

| Problem | Solution |
|---------|----------|
| "Name cannot be empty" error | Fill in all required fields (marked with *) |
| "Already exists" error | Check for duplicate names or codes |
| Form won't submit | Verify all fields meet validation requirements |

#### **Issue: Stock Not Updating**

| Problem | Solution |
|---------|----------|
| Product quantity not changing | Ensure production was recorded successfully |
| Material stock incorrect | Verify supply deliveries were recorded |
| Numbers don't match | Check formula configuration for accuracy |

#### **Issue: Cannot Delete Records**

| Problem | Solution |
|---------|----------|
| "Cannot delete" warning appears | Check for related records in other tables |
| Dependencies exist | Remove or archive dependent records first |
| Delete button not working | Ensure you have proper permissions |

### 7.2 Getting Help

**If you encounter issues:**

1. **Check this manual** for guidance
2. **Verify XAMPP services** are running
3. **Clear browser cache** and try again
4. **Contact your system administrator** for technical support

---

## 8. Appendices

### Appendix A: Field Specifications

**Code Fields:**
- Format: Uppercase letters and numbers
- Examples: PROD001, RAW025, SUP010
- Auto-generated by system
- Cannot be modified after creation

**Quantity Fields:**
- Format: Decimal numbers (2 decimal places)
- Must be positive (≥ 0)
- Examples: 25.50, 100.00, 0.25

**Price Fields:**
- Format: Decimal (2 decimal places)
- Currency: Malaysian Ringgit (RM)
- Must be greater than zero
- Examples: 35.90, 128.50

### Appendix B: Glossary

| Term | Definition |
|------|------------|
| **Bill of Materials (BOM)** | List of raw materials needed to produce one unit of a product (also called "Recipe" or "Formula") |
| **Production Batch** | A specific production run with unique ID, quantity, and date |
| **Raw Material** | Ingredients or components used to manufacture products |
| **Stock Level** | Current quantity of a product or material available |
| **Supplier** | Vendor who provides raw materials |

---

**End of User Manual**

**Manual Version:** 1.0  
**Last Updated:** 2025  
**System Version:** Production Management System v1.0

For technical support, please contact your system administrator.
