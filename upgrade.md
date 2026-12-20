# BTMS Upgrade & Feature Plan

## Project: Bhumis Tailor Management System (BTMS)
**Stack:** Laravel 12, PHP 8.2, MySQL, Blade + Alpine.js + Tailwind CSS, Firebase, WhatsApp Business API

---

## 1. Current State Assessment

### What Already Exists
| Feature | Status |
|---------|--------|
| Customer management | ✅ Full CRUD |
| Order management | ✅ With items, designs, measurements |
| Measurement definitions | ✅ `Measurement` model + `config('measurements')` |
| Order item measurements | ✅ Pivot table `order_item_measurements` |
| Custom design image upload | ✅ Per order item (max 5 images) |
| Camera capture | ✅ Alpine.js webcam snapshot |
| Measurement picker modal | ✅ Reuse previous customer measurements |
| WhatsApp notifications | ✅ Integrated |
| Firebase integration | ✅ Configured (credentials present) |
| Payroll & attendance | ✅ With overtime |
| Subscriptions & payments | ✅ Stripe/gateway ready |

### Gaps for Body Measurement Feature
| Gap | Detail |
|-----|--------|
| Customer media upload | No customer image/video upload exists |
| Auto measurement extraction | All measurements are manual text entry |
| Local storage backup | Files stored locally (`public/images/designs`); no off-site backup strategy |
| Customer profile photo | No avatar/profile image field | -> there is field in users profile_picture for avatar
| ML/AI pipeline | No pose estimation or computer vision service |  

---

## 2. Recommended Upgrades

### A. Infrastructure Upgrades

#### 1. Local File Storage (Priority: High) ✅ **Already Configured**
Your hosting provider offers unlimited local storage — no cloud migration needed. Keep using Laravel's `public` disk (symlinked to `storage/app/public`).

**Current setup works well:**
```php
// config/filesystems.php — already configured
'disks' => [
    'local' => ['driver' => 'local', 'root' => storage_path('app')],
    'public' => ['driver' => 'local', 'root' => storage_path('app/public'), 'url' => env('APP_URL').'/storage', 'visibility' => 'public'],
],
```

**For customer media uploads**, use a dedicated path structure:
```php
// In CustomerMediaController
$path = $request->file('media')->store("customers/{$customer->id}/media", 'public');
// Accessible at: /storage/customers/{id}/media/{filename}
```

**Note:** Ensure `php artisan storage:link` is run on deployment. For backups, consider periodic rsync to off-site storage.

#### 2. PHP & Laravel Version
- **Current:** Laravel 12, PHP 8.2 ✅ (modern, no immediate upgrade needed)
- **Recommended:** Stay on Laravel 12, upgrade PHP to 8.3/8.4 when stable for performance gains

#### 3. Frontend Framework
- **Current:** Blade + Alpine.js + Tailwind CSS v4
- **Recommended:** For complex upload/preview UIs, consider **Livewire v3** or **Inertia.js + Vue/React** to manage media upload state, progress bars, and image galleries more cleanly.

---

### B. Feature: Customer Image/Video Upload → Body Measurement

This is the core feature you requested. Here is the full implementation plan.

#### Database Schema

**Migration: `create_customer_media_table`**
```php
Schema::create('customer_media', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained()->onDelete('cascade');
    $table->enum('media_type', ['image', 'video']);
    $table->string('file_path');      // storage path
    $table->string('file_url');       // public CDN URL
    $table->json('extracted_measurements')->nullable(); // { chest: 38, waist: 32, ... }
    $table->decimal('confidence_score', 5, 2)->nullable();
    $table->enum('processing_status', ['pending', 'completed', 'failed'])->default('pending');
    $table->text('error_message')->nullable();
    $table->timestamps();
});
```

**Migration: `add_body_measurements_to_customers`**
```php
Schema::table('customers', function (Blueprint $table) {
    $table->string('profile_photo')->nullable();
    $table->json('body_measurements')->nullable(); // cached latest extracted values
    $table->decimal('height_cm', 5, 2)->nullable();
    $table->decimal('weight_kg', 5, 2)->nullable();
});
```

#### Models

**CustomerMedia model** (`app/Models/CustomerMedia.php`)
```php
class CustomerMedia extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'customer_id', 'media_type', 'file_path', 'file_url',
        'extracted_measurements', 'confidence_score',
        'processing_status', 'error_message',
    ];

    protected $casts = [
        'extracted_measurements' => 'array',
        'confidence_score' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
```

**Customer model updates** — add `media()` relationship and helper methods.

#### Controller

**CustomerMediaController** (`app/Http/Controllers/CustomerMediaController.php`)
```php
public function store(Request $request, Customer $customer)
{
    $request->validate([
        'media' => 'required|file|max:102400', // 100MB for video
        'media_type' => 'required|in:image,video',
        'height_cm' => 'nullable|numeric|min:50|max:250',
        'weight_kg' => 'nullable|numeric|min:20|max:300',
    ]);

    $path = $request->file('media')->store("customers/{$customer->id}/media", 'public');
    $url = Storage::url($path);

    $media = CustomerMedia::create([
        'customer_id' => $customer->id,
        'media_type' => $request->media_type,
        'file_path' => $path,
        'file_url' => $url,
        'processing_status' => 'pending',
    ]);

    // Dispatch to ML service for measurement extraction
    // MeasurementExtractionService::extract($media);

    return redirect()->back()->with('success', 'Media uploaded. Extracting measurements...');
}
```

#### Frontend UI

Add to `resources/views/customers/show.blade.php` or `edit.blade.php`:
- File input: `accept="image/*,video/*"`
- Image/video preview thumbnail
- Processing status badge (pending/completed/failed)
- Editable measurement fields with extracted values pre-filled
- "Re-extract" button for re-processing

---

### C. ML / AI Pipeline for Body Measurement

PHP cannot do pose estimation natively. You need an external service.

#### Option 1: Self-Hosted Python Service (Recommended for control)
**Stack:** Python + FastAPI + MediaPipe / OpenPose / YOLO-pose

**Workflow:**
1. Laravel uploads media to **local storage** (`storage/app/public/customers/{id}/media/`)
2. Laravel sends webhook to Python service with **local file path** or **signed URL**
3. Python service accesses file (via shared volume or HTTP), runs pose estimation
4. Calculates body ratios using a reference object (credit card, A4 paper, or known height)
5. Python service POSTs results back to Laravel via API

**Key measurements extractable:**
- Chest, waist, hip circumference
- Shoulder width, sleeve length
- Inseam, thigh, arm hole
- Neck, front/back neck
- Pant length, mohri

#### Option 2: Third-Party Body Measurement API
- **3DLOOK** — Mobile body measurement from photos
- **SizeMyTrueSize** — Apparel body measurement API
- **Bold Metrics** — AI body data from photos

---

### D. Other Recommended Upgrades

| Area | Recommendation |
|------|---------------|
| **Search** | Add Laravel Scout + Meilisearch/Algolia for customer/order search |
| **Notifications** | Add email notifications (currently mail driver is `log`) |
| **API** | Version your API routes (`/api/v1/...`) |
| **Testing** | Add Pest/PHPUnit feature tests for measurement extraction |
| **Background Jobs** | Use Redis + queues for media processing (currently `sync`) |
| **Caching** | Redis cache for product catalog and measurement configs |
| **Logging** | Centralized logging (currently `stack`/`single`) |

---

## 3. NVIDIA Models for Body Measurement

### Can you use NVIDIA models?

**Yes.** NVIDIA provides several computer vision and pose estimation models that can be adapted for body measurement extraction from customer images/videos.

### Recommended NVIDIA Models & Platforms

| Model / Platform | Use Case | Access |
|-----------------|----------|--------|
| **NVIDIA NIM** (NVIDIA Inference Microservices) | Pre-optimized computer vision models deployable via API | [build.nvidia.com](https://build.nvidia.com) |
| **NVIDIA Pose Estimation** (OpenPose, MediaPipe variants) | Human pose keypoint detection | NVIDIA NGC / TAO Toolkit |
| **NVIDIA Maxine** | Video effects, body tracking, gaze correction | NVIDIA Developer |
| **NVIDIA Omniverse Replicator** | Synthetic data generation for training pose models | NVIDIA Omniverse |
| **NVIDIA TAO Toolkit** | Train/fine-tune pose estimation models on your data | NVIDIA NGC |
| **NVIDIA Jetson** | Edge deployment for in-store cameras | NVIDIA Jetson modules |

### Specific Models to Explore

1. **NVIDIA NIM — Computer Vision NIMs**
   - Deploy pose estimation models as microservices
   - Call via REST API from your Laravel backend
   - Good for: quick integration without managing GPU infrastructure

2. **OpenPose on NVIDIA GPUs**
   - Multi-person pose estimation (135 keypoints: body, hands, face)
   - Excellent for tailoring measurements from full-body photos
   - Available via NVIDIA NGC

3. **MediaPipe Holistic (NVIDIA-optimized)**
   - Face, hand, and pose landmarks
   - Lightweight, good for mobile/web capture
   - Can be optimized with TensorRT on NVIDIA GPUs

4. **YOLO-Pose / YOLOv8-Pose**
   - Fast, accurate pose estimation
   - Good for real-time video processing
   - Trainable via NVIDIA TAO

### Integration Architecture with NVIDIA (Local Storage)

```
Customer uploads image/video
        ↓
Laravel stores file locally (storage/app/public/customers/{id}/media/)
        ↓
Laravel calls NVIDIA NIM / Python service (HTTP)
        ↓
NVIDIA model returns pose keypoints (x, y, confidence)
        ↓
Python service calculates body measurements from keypoints
        ↓
Results POSTed back to Laravel API
        ↓
Stored in customer_media.extracted_measurements
        ↓
Displayed in order creation form as pre-filled values
```

### Recommended Approach for Your Project

**Start with NVIDIA NIM** if you want minimal infrastructure:
- No GPU server management
- Pay-per-use or subscription
- REST API easy to call from Laravel via Guzzle/Http client
- **Media stays on your server** — send signed local URLs to NIM

**Move to self-hosted NVIDIA TAO + TensorRT** if you need:
- High volume (cost optimization)
- Full data privacy (no external API calls)
- Custom measurements specific to tailoring

---

## 4. Implementation Roadmap

### Phase 1: Foundation (Week 1-2)
- [ ] ✅ **Local storage already configured** — verify `php artisan storage:link` works on deployment
- [ ] Create `customer_media` migration and model
- [ ] Add customer media upload UI (image/video)
- [ ] Add `profile_photo` and `body_measurements` to customers table

### Phase 2: ML Pipeline (Week 3-5)
- [ ] Set up Python pose estimation service (MediaPipe or OpenPose)
- [ ] Integrate NVIDIA NIM or self-hosted model
- [ ] Build measurement calculation from pose keypoints
- [ ] Webhook/API callback from Python to Laravel

### Phase 3: Order Integration (Week 6)
- [ ] Show extracted measurements in order item creation
- [ ] Allow tailor to override auto-extracted values
- [ ] Save measurements to `order_item_measurements` pivot

### Phase 4: Polish (Week 7-8)
- [ ] Video frame extraction for measurement from video
- [ ] Confidence scoring and manual review workflow
- [ ] Bulk measurement import/export
- [ ] Tests and documentation

---

## 5. Estimated Effort

| Task | Effort |
|------|--------|
| Local storage verification | 0.5 day |
| Customer media upload UI | 2-3 days |
| Database models & migrations | 1 day |
| Python ML service setup | 3-5 days |
| NVIDIA model integration | 2-4 days |
| Laravel ↔ Python webhook | 1-2 days |
| Order form integration | 2-3 days |
| Testing & QA | 2-3 days |
| **Total** | **~2-3 weeks** |

---

## 6. Files to Create/Modify

### New Files
- `database/migrations/xxxx_create_customer_media_table.php`
- `app/Models/CustomerMedia.php`
- `app/Http/Controllers/CustomerMediaController.php`
- `app/Services/MeasurementExtractionService.php`
- `routes/web.php` — add customer media routes
- `resources/views/customers/show.blade.php` — add media upload section
- `upgrade.md` (this file)

### Modified Files
- `app/Models/Customer.php` — add `media()` relationship, `body_measurements` cast
- `app/Http/Controllers/OrderController.php` — use extracted measurements in order items

---

## 7. Next Steps

1. **Decide on ML approach:** NVIDIA NIM (managed) vs self-hosted Python (control)
2. **Create the database migrations** for `customer_media`
3. **Build the upload UI** on the customer show page
4. **Integrate the pose estimation model**

Would you like me to start implementing any specific part — the migrations, the upload controller, or the NVIDIA model integration?
