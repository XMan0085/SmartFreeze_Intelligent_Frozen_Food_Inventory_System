# SmartFreeze - FF Enterprise Frozen Food Inventory System

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat&logo=mysql)
![License](https://img.shields.io/badge/License-MIT-green.svg)

A comprehensive web-based management system for frozen food enterprises, handling supplier management, raw material inventory, product formulas, production tracking, and supply chain operations.

## 🎯 Features

### 📦 Supplier Management
- Add, update, and delete suppliers
- Track supplier information (name, address, phone, type)
- View supplier supply history
- Dependency checking before deletion
- Beautiful SweetAlert2 confirmations

### 🥫 Raw Material Management
- Add and manage raw materials
- Real-time stock calculation based on supplies and production
- Track material types and units (kg, g, etc.)
- Search and filter materials
- Low stock warnings

### 🍰 Product Management
- Create and manage products
- Define product pricing
- Track product stock automatically
- Stock updates via production system
- Product formula management

### 🔬 Product Formula System
- Define raw material recipes for each product
- Specify exact quantities needed per unit
- Calculate maximum production capacity
- Visual formula dashboard
- Material usage tracking

### 🏭 Production System
- Production planning with real-time stock checking
- Automatic stock updates (product +, raw materials -)
- Production history tracking
- Material consumption logging
- Beautiful production confirmations with details

### 🚚 Supply Management
- Multi-material supply forms
- Bulk material additions in one transaction
- Automatic stock balance calculations
- Supply history by supplier
- Stock validation

### 📊 Status Dashboards
- Product status with production history
- Supply status tracking
- Stock status overview
- Real-time stock balance calculations
- Production capacity analysis

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+ (PHP 8.2 validated)
- **Database**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Components**: SweetAlert2, Font Awesome
- **Architecture**: MVC-inspired with separation of concerns

## 📋 Prerequisites

- PHP 7.4 or higher; PHP 8.2 recommended
- MySQL 8.0 or higher
- Apache/Nginx web server
- Web browser (Chrome, Firefox, Safari, Edge)

## 🚀 Installation

### 1. Clone or Download the Project
```bash
git clone https://github.com/XMan0085/SmartFreeze_Intelligent_Frozen_Food_Inventory_System.git
cd SmartFreeze_Intelligent_Frozen_Food_Inventory_System
```

### 2. Database Setup

Create a MySQL database. The repository does not currently include a bundled
`database/schema.sql` file, so create the following application tables and
columns before starting the system:

```sql
CREATE DATABASE ffenterprise;
USE ffenterprise;
```

Required tables:

- `supplier`
- `raw_material`
- `supplier_raw`
- `product`
- `product_raw`
- `production`
- `production_materials`

The SQL schema must include foreign keys and the code identifiers used by the
application:

- Supplier: `supplier_code`
- Raw material: `raw_code`
- Product: `product_code` and `product_id`
- Production: `production_id` and `quantity_produced`

Optional columns such as `created_at` and `updated_at` are detected by the
application, but they are recommended for audit and change tracking.

### 3. Configure Database Connection

Edit `connection.php`:

```php
<?php
$host = 'localhost';
$username = 'your_username';
$password = 'your_password';
$database = 'ffenterprise';

$condb = mysqli_connect($host, $username, $password, $database);

if (!$condb) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
```

### 4. Set Permissions

```bash
chmod 755 *.php
chmod 644 connection.php
```

### 5. Configure Web Server

**Apache (.htaccess):**
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L,QSA]
```

**Nginx:**
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 6. Access the Application

Open your browser and navigate to:
```
http://localhost/SmartFreeze_Intelligent_Frozen_Food_Inventory_System/
```

## 📁 Project Structure

```
SmartFreeze_Intelligent_Frozen_Food_Inventory_System/
├── index.php                           # Dashboard/Home page
├── connection.php                      # Database configuration
├── header.php                          # Common header template
│
├── Supplier Management
│   ├── supplier-list.php               # List all suppliers
│   ├── supplier-signup-form.php        # Add supplier form
│   ├── supplier-signup-process.php     # Add supplier handler
│   ├── supplier-update-form.php        # Update supplier form
│   ├── supplier-update-process.php     # Update supplier handler
│   └── supplier-delete-process.php     # Delete supplier handler
│
├── Raw Material Management
│   ├── raw-material-list.php           # List raw materials
│   ├── raw-signup-form.php             # Add material form
│   └── raw-delete-process.php          # Delete material handler
│
├── Product Management
│   ├── product-list.php                # List all products
│   ├── product-add.php                 # Add product form
│   ├── product-add-process.php         # Add product handler
│   ├── product-update-form.php         # Update product form
│   ├── product-delete-process.php      # Delete product handler
│   ├── product-manage-formula.php      # Manage product formulas
│   └── product-formula-dashboard.php   # Formula overview
│
├── Production System
│   ├── product-produce.php             # Production form & handler
│   └── product-status.php              # Production history
│
├── Supply Management
│   ├── supply-form.php                 # Add supply form
│   ├── secure-supply-process.php       # Supply handler
│   └── supply-status.php               # Supply history
│
├── Utilities
│   ├── stock-diagnostic.php            # Stock troubleshooting tool
│   └── stock-status.php                # Stock overview
│
└── `header.php` and page PHP files contain embedded CSS and JavaScript
```

## 🗄️ Database Schema

### Key Tables

**`supplier`**
- supplier_code (PK)
- name
- address
- phone
- supplier_type
- created_at, updated_at

**`raw_material`**
- raw_material_id (PK)
- raw_code (UNIQUE)
- name_raw
- material_type
- unit
- description

**`product`**
- product_id (PK)
- product_code (UNIQUE)
- product_name
- quantity (auto-updated via production)
- price

**`product_raw`** (Formula)
- id (PK)
- product_code (FK)
- raw_code (FK)
- quantity_needed

**`production`**
- id (PK)
- production_id (UNIQUE)
- product_code (FK)
- quantity_produced
- production_date

**`supplier_raw`** (Supply records)
- id (PK)
- supplier_code (FK)
- raw_code (FK)
- quantity
- date_supplied

**`production_materials`** (Material usage log)
- id (PK)
- production_id (FK)
- raw_code (FK)
- quantity_consumed

## 🔐 Security Features

- ✅ **CSRF Protection**: Token-based validation on all forms
- ✅ **Prepared Statements**: SQL injection prevention
- ✅ **Input Validation**: Server-side validation for all inputs
- ✅ **XSS Prevention**: HTML escaping on all outputs
- ✅ **Transaction Management**: Database integrity with rollback support
- ✅ **Session Security**: Secure session handling
- ✅ **Error Logging**: Comprehensive error tracking

## 📊 Key Functionality

### Stock Calculation System

The system uses **dynamic calculation** for raw material stock:

```sql
Stock Balance = Total Supplied - Total Used in Production

WHERE:
- Total Supplied = SUM(supplier_raw.quantity)
- Total Used = SUM(product_raw.quantity_needed × production.quantity_produced)
```

This ensures accurate, real-time stock levels without manual updates.

The Stock Status dashboard can export the current report as a UTF-8 CSV file.
Search, stock-level filters, and sort order are carried into the export. The
report includes material codes, units, supplied and used totals, current
balance, and stock status.

### Production Process

1. User selects product and quantity
2. System checks raw material availability
3. Validates sufficient stock for all materials
4. Creates production record
5. **Automatically updates**:
   - Product stock (+quantity_produced)
   - Raw material consumption (logged for calculation)
6. Shows detailed success message

### Supply Process

1. User selects supplier
2. Adds multiple raw materials with quantities
3. System validates all inputs
4. Creates supply records
5. Stock automatically recalculated
6. Beautiful confirmation with all details

## 🎨 UI/UX Features

- **Modern Design**: Gradient backgrounds, card layouts
- **SweetAlert2 Modals**: Beautiful confirmations and messages
- **Responsive Design**: Works on desktop, tablet, mobile
- **Real-time Validation**: Instant feedback on forms
- **Loading Indicators**: Visual feedback during processing
- **Font Awesome Icons**: Professional iconography
- **Smooth Animations**: fadeIn, slideDown effects
- **Color-coded Status**: Visual stock level indicators

## 🐛 Troubleshooting

### Stock Shows Zero After Production

Run the diagnostic tool:
```
http://localhost/SmartFreeze_Intelligent_Frozen_Food_Inventory_System/stock-diagnostic.php
```

This will identify if:
- Production records exist but stock isn't updating
- Product_id vs product_code mismatch
- Query issues in the update process

### Common Issues

**Issue**: Product stock not updating during production
- **Solution**: Confirm `product-produce.php` updates `product.quantity` using
  `product_code`, and verify that the production transaction committed
  successfully

**Issue**: Raw material stock calculation incorrect
- **Solution**: Verify supply and production records exist, then compare the
  totals used in Stock Calculation System. The application should not maintain
  a separate raw-material stock balance column.

**Issue**: Database connection returns HTTP 503
- **Solution**: Confirm MySQL is running, database `ffenterprise` exists,
  `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE`, and `DB_PORT` in
  `connection.php` are correct, and the configured user has table permissions.

## 🔄 Recent Updates

### Inventory and Security Fix (2026-12-08)
- ✅ Added filtered CSV export to the stock dashboard, including spreadsheet
  formula-injection protection for text fields
- ✅ Replaced cartesian stock joins with independent supply and usage totals
- ✅ Corrected raw-material stock calculations across production, formula,
  stock, supply, and update screens
- ✅ Added CSRF protection and POST validation for formula updates
- ✅ Changed product deletion from GET to POST and added CSRF validation
- ✅ Validated production quantities before processing
- ✅ Added a missing `SERVER_NAME` guard for database environment detection

### Existing Platform Improvements
- ✅ Added SweetAlert2 confirmations and success/error dialogs
- ✅ Added prepared statements and server-side input validation
- ✅ Added dependency checking and controlled force-delete workflows
- ✅ Added dynamic raw-material stock calculations and stock diagnostics

## 📝 Best Practices

### Adding New Features

1. **Follow the MVC pattern**: Separate form (view), process (controller), and database (model)
2. **Use prepared statements**: Always use `mysqli_prepare()` and `mysqli_stmt_bind_param()`
3. **Implement CSRF protection**: Include token in all forms
4. **Add transactions**: Use `mysqli_begin_transaction()` and `mysqli_commit()`
5. **Validate inputs**: Server-side validation is mandatory
6. **Escape outputs**: Use `htmlspecialchars()` on all displayed data
7. **Log errors**: Use `error_log()` for debugging
8. **Use SweetAlert2**: For all user-facing messages

### Code Style

- Use meaningful variable names
- Add comments for complex logic
- Keep functions focused (single responsibility)
- Use consistent indentation (4 spaces)
- Follow PHP naming conventions

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👥 Authors

- **FF Enterprise Team** - *Initial work*

## 🙏 Acknowledgments

- SweetAlert2 for beautiful alerts
- Font Awesome for icons
- Bootstrap concepts for responsive design
- PHP & MySQL communities

## 📞 Support

For support, email support@ff-enterprise.com or open an issue in the repository.

## 🔮 Future Enhancements

- [ ] User authentication and role management
- [ ] Sales tracking module
- [ ] Inventory reports and analytics
- [ ] Export data to PDF/Excel
- [ ] Email notifications for low stock
- [ ] Multi-language support
- [ ] RESTful API for mobile apps
- [ ] Barcode/QR code integration

---

**Made with ❤️ by FF Enterprise Team** | **Streamlining Frozen Food Operations**
