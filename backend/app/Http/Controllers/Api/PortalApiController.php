<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cabinet;
use App\Models\Division;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\HeroSlide;
use App\Models\Inventory;
use App\Models\Meeting;
use App\Models\OprecBatch;
use App\Models\OrganizationSetting;
use App\Models\Post;
use App\Models\ScheduleTag;
use App\Models\User;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalApiController extends Controller
{
    public function home()
    {
        $cabinet = Cabinet::active();
        $upcomingEvents = Event::with(['division', 'scheduleTag'])
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->whereIn('payment_status', ['free', 'paid', 'pending']),
            ])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('status', 'approved')
            ->where('is_public_registration', true)
            ->whereHas('scheduleTag', fn ($q) => $q->where('is_blackout', false))
            ->where('end_at', '>=', now())
            ->orderBy('start_at')
            ->limit(3)
            ->get()
            ->map(fn (Event $e) => $this->serializeEvent($e));

        $latestPosts = Post::with('author')
            ->where('is_published', true)
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Post $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category,
                'thumbnail' => $p->thumbnail,
                'content' => $p->content,
                'published_at' => $p->published_at?->toIso8601String(),
                'published_label' => $p->published_at?->translatedFormat('d M Y'),
                'author_name' => $p->author?->name,
            ]);

        $divisions = Division::withCount('users')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Division $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'code' => $d->code,
                'unit_type' => $d->unit_type,
                'description' => $d->description,
                'banner_photo' => $d->banner_photo,
                'work_programs' => $d->work_programs ?? [],
                'users_count' => $d->users_count,
            ]);

        $pimpinanMembers = User::whereHas('division', fn ($q) => $q->where('unit_type', 'pimpinan'))
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => [
                'name' => $u->name,
                'position' => $u->position,
                'avatar' => $u->avatar,
            ]);

        $heroSlides = HeroSlide::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HeroSlide $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'subtitle' => $s->subtitle,
                'image_path' => $s->image_path,
                'focal_x' => (int) ($s->focal_x ?? 50),
                'focal_y' => (int) ($s->focal_y ?? 38),
                'cta_label' => $s->cta_label,
                'cta_url' => $s->cta_url,
                'sort_order' => $s->sort_order,
            ])
            ->values();

        $activeOprecs = OprecBatch::with(['picDivision', 'picUser', 'event'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (OprecBatch $b) => $b->is_open)
            ->map(function (OprecBatch $b) {
                $audience = $b->audience ?? 'semua_mahasiswa';

                return [
                    'id' => $b->id,
                    'title' => $b->title,
                    'slug' => $b->slug,
                    'oprec_type' => $b->oprec_type ?? 'pengurus',
                    'audience' => $audience,
                    'audience_label' => $audience === 'khusus_pengurus'
                        ? 'Khusus Pengurus Aktif'
                        : 'Terbuka untuk Semua Mahasiswa',
                    'pic_division_name' => $b->picDivision?->name,
                    'pic_user_name' => $b->picUser?->name,
                    'event_title' => $b->event?->title,
                    'committee_divisions' => $b->committee_divisions ?? [],
                    'end_date_label' => $b->end_date->translatedFormat('d F Y'),
                ];
            })
            ->values();

        $firstActiveOprec = $activeOprecs->first();

        $featuredGalleries = Gallery::with('division')
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('event_date')
            ->limit(3)
            ->get()
            ->map(fn (Gallery $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'slug' => $g->slug,
                'category' => $g->category,
                'event_date_label' => $g->event_date?->translatedFormat('d M Y'),
                'location' => $g->location,
                'cover_image' => $g->cover_image,
                'photos_count' => count($g->allPhotos()),
                'division_name' => $g->division?->name,
            ])
            ->values();

        return response()->json([
            'hero_slides' => $heroSlides,
            'cabinet' => $cabinet ? [
                'id' => $cabinet->id,
                'name' => $cabinet->name,
                'vision' => $cabinet->vision,
                'mission' => $cabinet->mission,
                'philosophy' => $cabinet->philosophy,
                'logo_path' => $cabinet->logo_path,
                'start_date' => $cabinet->start_date->toDateString(),
                'end_date' => $cabinet->end_date->toDateString(),
            ] : null,
            'settings' => [
                'org_name' => OrganizationSetting::getValue('org_name', 'HIMADIRA'),
                'org_full_name' => OrganizationSetting::getValue('org_full_name', 'Himpunan Mahasiswa D3 RPLA — Telkom University'),
                'tagline' => OrganizationSetting::getValue('tagline'),
                'about' => OrganizationSetting::getValue('about'),
                'address' => OrganizationSetting::getValue('address'),
                'email' => OrganizationSetting::getValue('email', 'himadiraofficial@gmail.com'),
                'instagram' => OrganizationSetting::getValue('instagram', '@himadiraofficial'),
                'youtube' => OrganizationSetting::getValue('youtube', 'HIMADIRA Telkom University'),
                'tiktok' => OrganizationSetting::getValue('tiktok', '@himadiratelu'),
            ],
            'stats' => [
                'pengurus' => User::where('is_active', true)->whereNotNull('division_id')->count(),
                'biro' => Division::where('unit_type', 'biro')->count(),
                'departemen' => Division::where('unit_type', 'departemen')->count(),
                'divisi' => Division::whereIn('unit_type', ['biro', 'departemen'])->count(),
                'proker' => Event::where('cabinet_id', $cabinet?->id)
                    ->where('status', 'approved')
                    ->whereHas('scheduleTag', fn ($q) => $q->where('is_blackout', false))
                    ->count(),
                'inventaris' => (int) Inventory::where('is_borrowable', true)->sum('available_stock'),
            ],
            'pimpinan' => $pimpinanMembers,
            'active_oprecs' => $activeOprecs,
            'active_oprec' => $firstActiveOprec,
            'upcoming_events' => $upcomingEvents,
            'latest_posts' => $latestPosts,
            'featured_galleries' => $featuredGalleries,
            'divisions' => $divisions,
        ]);
    }

    public function cabinet()
    {
        $cabinet = Cabinet::active();
        $units = Division::with(['users' => fn ($q) => $q->where('is_active', true)->orderBy('id')])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Division $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'code' => $d->code,
                'unit_type' => $d->unit_type,
                'description' => $d->description,
                'banner_photo' => $d->banner_photo,
                'work_programs' => $d->work_programs ?? [],
                'members' => $d->users->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nim' => $u->nim,
                    'position' => $u->position,
                    'avatar' => $u->avatar,
                ])->values(),
            ]);

        return response()->json([
            'cabinet' => $cabinet ? [
                'id' => $cabinet->id,
                'name' => $cabinet->name,
                'vision' => $cabinet->vision,
                'mission' => $cabinet->mission,
                'philosophy' => $cabinet->philosophy,
                'logo_path' => $cabinet->logo_path,
                'start_date' => $cabinet->start_date->toDateString(),
                'end_date' => $cabinet->end_date->toDateString(),
            ] : null,
            'units' => $units,
        ]);
    }

    public function calendar(Request $request)
    {
        $cabinet = Cabinet::active();
        $tags = ScheduleTag::orderBy('id')->get();
        $events = Event::with(['division', 'scheduleTag'])
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->whereIn('payment_status', ['free', 'paid', 'pending']),
            ])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->where('status', 'approved')
            ->orderBy('start_at')
            ->get()
            ->map(fn (Event $e) => $this->serializeEvent($e));

        $meetings = Meeting::query()
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderBy('start_at')
            ->get()
            ->map(fn (Meeting $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'location' => $this->sanitizePublicMeetingLocation($m->location),
                'start_at' => $m->start_at->toIso8601String(),
                'end_at' => $m->end_at->toIso8601String(),
                'start_label' => $m->start_at->translatedFormat('d M Y, H:i'),
                'end_time' => $m->end_at->format('H:i'),
            ]);

        $dateCheck = $request->filled('cek_tanggal')
            ? app(ScheduleConflictService::class)->inspectDate((string) $request->string('cek_tanggal'))
            : null;

        return response()->json([
            'cabinet' => $cabinet ? ['id' => $cabinet->id, 'name' => $cabinet->name] : null,
            'tags' => $tags,
            'events' => $events,
            'meetings' => $meetings,
            'date_check' => $dateCheck,
        ]);
    }

    public function checkConflict(Request $request)
    {
        $validated = $request->validate([
            'cabinet_id' => 'required|integer|exists:cabinets,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date',
            'is_full_day' => 'nullable|boolean',
            'schedule_tag_id' => 'nullable|integer',
            'ignore_event_id' => 'nullable|integer',
            'ignore_meeting_id' => 'nullable|integer',
        ]);

        $conflict = app(ScheduleConflictService::class)->checkConflict(
            cabinetId: (int) $validated['cabinet_id'],
            startAt: Carbon::parse($validated['start_at']),
            endAt: Carbon::parse($validated['end_at']),
            isFullDay: (bool) ($validated['is_full_day'] ?? false),
            scheduleTagId: $validated['schedule_tag_id'] ?? null,
            ignoreEventId: $validated['ignore_event_id'] ?? null,
            ignoreMeetingId: $validated['ignore_meeting_id'] ?? null,
        );

        return response()->json([
            'has_conflict' => $conflict !== null,
            'message' => $conflict,
        ]);
    }

    public function posts(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        $query = Post::with('author')
            ->where('is_published', true)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%");
                });
            })
            ->when($category !== '' && strtolower($category) !== 'semua', fn ($q) => $q->where('category', $category))
            ->latest('published_at');

        $paginator = $query->paginate($perPage);

        $categories = Post::where('is_published', true)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->values();

        $posts = collect($paginator->items())->map(fn (Post $p) => [
            'id' => $p->id,
            'title' => $p->title,
            'slug' => $p->slug,
            'category' => $p->category,
            'thumbnail' => $p->thumbnail,
            'content' => $p->content,
            'excerpt' => Str::limit(strip_tags((string) $p->content), 160),
            'published_at' => $p->published_at?->toIso8601String(),
            'published_label' => $p->published_at?->translatedFormat('d M Y'),
            'author_name' => $p->author?->name,
        ])->values();

        return response()->json([
            'posts' => $posts,
            'categories' => $categories,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function postDetail(string $slug)
    {
        $post = Post::with('author')->where('slug', $slug)->where('is_published', true)->firstOrFail();

        return response()->json([
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'thumbnail' => $post->thumbnail,
            'content' => $post->content,
            'published_label' => $post->published_at?->translatedFormat('d F Y'),
            'author_name' => $post->author?->name,
        ]);
    }

    protected function sanitizePublicMeetingLocation(?string $location): string
    {
        return 'Agenda Internal Pengurus';
    }

    protected function serializeEvent(Event $e): array
    {
        return [
            'id' => $e->id,
            'title' => $e->title,
            'slug' => $e->slug,
            'description' => $e->description,
            'location' => $e->location,
            'start_at' => $e->start_at->toIso8601String(),
            'end_at' => $e->end_at->toIso8601String(),
            'start_label' => $e->start_at->translatedFormat('d M Y, H:i'),
            'end_label' => $e->end_at->translatedFormat('d M Y, H:i'),
            'is_full_day' => (bool) $e->is_full_day,
            'is_blackout' => (bool) $e->is_blackout,
            'is_public_registration' => (bool) $e->is_public_registration,
            'quota' => $e->quota,
            'remaining_quota' => $e->remaining_quota,
            'ticket_price' => $e->ticket_price,
            'status' => $e->status,
            'division_name' => $e->division?->name ?? 'HIMADIRA',
            'division_code' => $e->division?->code ?? 'HIMADIRA',
            'tag_name' => $e->scheduleTag?->name ?? 'Agenda',
            'tag_color' => $e->scheduleTag?->color ?? '#0284c7',
        ];
    }
}
