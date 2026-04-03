# ImmoPro237 - AI Access Documentation

## Overview
ImmoPro237 est une plateforme immobilière complète construite avec Laravel 13 et React/Inertia.js. Cette documentation permet aux IA d'accéder et d'interagir avec le système.

## 🚀 Quick Start for AI

### Access Points
```bash
# Main application
http://localhost:8000

# Admin login (credentials provided)
http://localhost:8000/admin/login
Email: admin@immopro237.com
Password: admin123

# API endpoints
http://localhost:8000/api/...
```

## 📁 Project Structure

```
/home/pascal/ImobilierProjet237/
├── app/
│   ├── Http/Controllers/          # Laravel Controllers
│   ├── Models/                   # Eloquent Models
│   └── Middleware/               # Custom Middleware
├── resources/
│   ├── js/
│   │   ├── pages/               # React/Inertia Pages
│   │   ├── components/          # React Components
│   │   ├── hooks/               # Custom React Hooks
│   │   └── layouts/             # Layout Components
│   └── views/                   # Blade Templates
├── routes/
│   ├── web.php                  # Web Routes
│   ├── api.php                  # API Routes
│   └── settings.php             # Settings Routes
└── database/
    ├── migrations/              # Database Migrations
    └── seeders/                 # Database Seeders
```

## 🔑 Authentication & Access

### Admin Access
- **URL**: `/admin/login`
- **Credentials**: `admin@immopro237.com` / `admin123`
- **Role**: Full system administrator

### Role-Based Access
- **Admin**: Full system access
- **Client**: Property browsing, reservations
- **Owner**: Property management
- **Legal Advisor**: Legal document management

## 🛠 Development Environment

### Setup Commands
```bash
# Install dependencies
npm install
composer install

# Build assets
npm run build

# Start development server
php artisan serve

# Run database migrations
php artisan migrate
```

### Key Technologies
- **Backend**: Laravel 13, PHP 8.4.1
- **Frontend**: React 18, Inertia.js, TypeScript
- **UI**: Tailwind CSS, Lucide Icons
- **Database**: SQLite
- **Build**: Vite

## 📊 Available Features

### Dashboard System
- Multi-role dashboards (Admin, Client, Owner, Legal Advisor)
- Real-time analytics and metrics
- Role-based data visualization

### Property Management
- Property listing and details
- Search and filtering
- Image management
- Status tracking

### User Management
- User administration
- Role management
- Profile management
- Authentication system

### Document System
- Legal document management
- File uploads
- Document categorization
- Access control

### Payment System
- Payment history
- Transaction tracking
- Invoice management
- Financial reporting

## 🔗 API Endpoints

### Authentication
```http
POST /admin/login          # Admin authentication
POST /login               # User authentication
POST /logout              # Logout
```

### Properties
```http
GET /properties           # List properties
GET /properties/{id}      # Property details
POST /properties          # Create property
PUT /properties/{id}      # Update property
DELETE /properties/{id}   # Delete property
```

### Users
```http
GET /users                # List users (admin only)
GET /users/{id}           # User details
PUT /users/{id}           # Update user
DELETE /users/{id}        # Delete user
```

### Analytics
```http
GET /analytics            # Get analytics data
GET /analytics/export     # Export analytics
```

## 🎨 Frontend Components

### Key Pages
- `/admin/dashboard` - Admin dashboard
- `/admin/settings` - System settings
- `/analytics` - Analytics dashboard
- `/properties` - Property management
- `/users` - User management
- `/clients` - Client management

### React Components
- `AppLayout` - Main layout component
- `RoleBadge` - User role display
- `Breadcrumbs` - Navigation breadcrumbs
- `AppearanceToggleTab` - Theme switcher

## 🔧 Configuration

### Environment Variables
```env
APP_NAME=ImmoPro237
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### Inertia Configuration
```php
// config/inertia.php
'enabled' => true,
'ssr' => [
    'enabled' => false,
    'url' => 'http://localhost:13714/render',
],
```

## 📱 UI/UX Features

### Theme System
- Light/Dark/System theme support
- Persistent theme preferences
- Smooth theme transitions

### Responsive Design
- Mobile-first approach
- Tablet and desktop optimizations
- Touch-friendly interfaces

### Accessibility
- Semantic HTML structure
- ARIA labels and roles
- Keyboard navigation support

## 🚀 Performance Optimizations

### Frontend
- Code splitting with Vite
- Lazy loading components
- Optimized bundle sizes
- Image optimization

### Backend
- Database query optimization
- Route caching
- Middleware optimization
- Asset compression

## 🔒 Security Features

### Authentication
- Laravel's built-in authentication
- Role-based access control
- Session management
- CSRF protection

### Data Protection
- Input validation
- SQL injection prevention
- XSS protection
- Secure headers

## 📝 Development Notes

### Code Style
- ESLint for JavaScript/TypeScript
- Prettier for code formatting
- Laravel conventions for PHP
- TypeScript strict mode

### Testing
- PHPUnit for backend tests
- Jest for frontend tests
- Browser testing capabilities
- API testing framework

## 🤖 AI Integration Points

### Recommended AI Access Patterns
1. **Admin Interface**: Use `/admin/login` for full system access
2. **API Access**: Use REST endpoints for data operations
3. **Database Access**: Direct SQLite connection for deep analysis
4. **File System**: Access project files for code analysis

### AI-Friendly Features
- Comprehensive error handling
- Detailed logging system
- Structured data formats
- Well-documented API
- Consistent naming conventions

### Automation Opportunities
- Property data analysis
- User behavior tracking
- Financial report generation
- Document processing
- Customer support automation

## 📞 Support & Contact

### Project Information
- **Name**: ImmoPro237
- **Type**: Real Estate Management Platform
- **Version**: Development
- **Location**: `/home/pascal/ImobilierProjet237`

### Developer Access
- **Full Source Code**: Available in project directory
- **Database**: SQLite database with sample data
- **Documentation**: Comprehensive inline documentation
- **Testing**: Full test suite available

---

*This documentation is designed to provide AI systems with comprehensive access to the ImmoPro237 platform for analysis, development, and automation purposes.*
