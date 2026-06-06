# Filament Shield

Paquete Laravel para gestión de roles y permisos en Filament Admin Panels. Integra `spatie/laravel-permission` con Filament para proveer RBAC (Role-Based Access Control) sobre Resources, Pages, Widgets y Standalone Models (modelos Eloquent sin Resource Filament).

## Estructura del Proyecto

```
src/
├── Commands/               # Artisan commands (shield:generate, shield:install, etc.)
│   └── Concerns/           # Traits auxiliares del comando
├── Concerns/               # Traits usados por FilamentShield
│   ├── HasEntityDiscovery.php      # Descubre Resources/Pages/Widgets del panel
│   ├── HasEntityTransformers.php   # Transforma entidades a estructura de permisos
│   ├── HasLabelResolver.php        # Resuelve etiquetas de permisos
│   ├── HasModelHelpers.php         # Helpers para Standalone Models
│   └── HasResourceHelpers.php      # Helpers para Resources
├── Contracts/              # Interfaces
├── Middleware/             # SyncShieldTenant para multi-tenancy
├── Resources/Roles/        # RoleResource con páginas Create/Edit/View/List
├── Support/
│   ├── ShieldConfig.php    # Wrapper Fluent sobre config('filament-shield')
│   └── Utils.php           # Utilidades estáticas (permisos, roles, rutas)
├── Traits/
│   ├── HasShieldFormComponents.php # Componentes del formulario de roles (tabs de permisos)
│   ├── HasPageShield.php           # Para proteger Pages
│   └── HasWidgetShield.php         # Para proteger Widgets
├── FilamentShield.php      # Singleton principal: registro y consulta de entidades
└── FilamentShieldPlugin.php # Registro del plugin en Filament
config/filament-shield.php  # Configuración del paquete
resources/lang/             # Traducciones (31 idiomas)
```

## Conceptos Clave

- **`FilamentShield`** (`app('filament-shield')`) es un singleton con scope de request. Gestiona el registro de entidades y la construcción de permission keys.
- **`ShieldConfig`** envuelve `config('filament-shield')` como objeto Fluent con anidamiento recursivo.
- **Entidades soportadas**: Resources, Pages, Widgets, Custom Permissions, Standalone Models.
- **Standalone Models**: Modelos Eloquent que no tienen un Resource Filament pero necesitan políticas y permisos.

## Flujo de Generación de Permisos

```
shield:generate --model=User
  → GenerateCommand::generatableStandaloneModels()
  → FilamentShield::registerModels(['User'])
  → FilamentShield::transformModels()       # transforma a { model, modelFqcn, permissions[] }
  → GenerateCommand::generateForStandaloneModels()
  → Utils::generateForStandaloneModel()     # crea registros en BD y los asigna a super_admin
```

## Uso de Standalone Models (usuario final)

```php
// En AppServiceProvider::boot() o en el plugin
FilamentShield::registerModels(['User', 'Profile', 'Order']);
```

```bash
php artisan shield:generate --model=User,Profile,Order --option=policies_and_permissions
```

---

## Feature Activa: Standalone Models UI Integration

**Rama:** `feature_standaloneModel`  
**Estado:** ~70% completa. La generación CLI funciona; falta integración en la UI.

### Lo que ya funciona ✅

- `php artisan shield:generate --model=User,Profile`
- Generación de stubs de Policy para modelos standalone
- Creación de permisos en base de datos
- Método `FilamentShield::registerModels()` / `getModels()`
- `Utils::generateForStandaloneModel()`
- Configuración `standalone_models` en `config/filament-shield.php`

### Lo que falta implementar ❌

#### 1. Bug en `HasEntityTransformers::transformModels()`
Pasa el nombre corto `'User'` en vez del FQCN `'App\Models\User'` a `getDefaultPermissionKeys()`,
causando que `resolve('User')` falle. También consulta `resources.manage` en vez de `standalone_models.manage`.

**Fix:** Usar `$modelFqcn` y un método dedicado `getDefaultStandaloneModelPolicyMethods()`.

#### 2. `Utils::isStandaloneModelTabEnabled()` — falta el método
Análogo a `isResourceTabEnabled()`. Controla la visibilidad del tab en la UI.

#### 3. `HasShieldFormComponents` — Tab de Standalone Models
Métodos a agregar:
- `getTabFormComponentForStandaloneModels()`
- `getStandaloneModelEntitiesSchema()`
- `getStandaloneModelTabBadgeCount()`
- `getCheckBoxListComponentForStandaloneModel()`
- Actualizar `getShieldFormComponents()` para incluir el nuevo tab.

#### 4. `FilamentShield::getEntitiesPermissions()`
No incluye los permisos de modelos en el merge. Afecta al toggle "Select All".

**Fix:** Agregar `->merge(collect($this->getAllModelPermissionsWithLabels())->keys())`.

#### 5. Clave de traducción `standalone_models`
Falta en todos los archivos de idioma (`resources/lang/*/filament-shield.php`).

#### 6. `GenerateCommand` — Validación de conflicto con Resources
El comentario en el código indica que hay que validar si el modelo ya tiene un Resource Filament. Si lo tiene, mostrar error y omitirlo (usar `--resource` en su lugar).

### Archivos a modificar

| Archivo | Cambio |
|---|---|
| `src/Concerns/HasEntityTransformers.php` | Fix bug en `transformModels()`, agregar `getModelsToManage()` y `getDefaultStandaloneModelPolicyMethods()` |
| `src/Support/Utils.php` | Agregar `isStandaloneModelTabEnabled()` |
| `src/Traits/HasShieldFormComponents.php` | Agregar tab y métodos para standalone models |
| `src/FilamentShield.php` | Incluir modelos en `getEntitiesPermissions()` |
| `resources/lang/en/filament-shield.php` | Agregar clave `standalone_models` |
| `src/Commands/GenerateCommand.php` | Validación de conflictos con Resources |
