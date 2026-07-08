<?php

namespace App\Http\Controllers;

use App\Models\AcademicGroup;
use App\Models\AcademicResource;
use App\Models\User;
use App\Services\GroupAccess;
use App\Services\NotificationService;
use App\Services\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;

class ResourceController extends Controller
{
    private const RESOURCE_TYPES = ['PDF', 'DOC', 'DOCX', 'PPT', 'PPTX', 'XLS', 'XLSX', 'SHEET', 'IMAGE', 'AUDIO', 'OTHER'];

    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type');
        $groupId = $request->query('groupId');
        $status = $request->query('status');
        $user = $request->user();
        $adminView = $user?->isAdmin() && $request->boolean('admin');

        $resources = AcademicResource::query()
            ->with(['group', 'uploader'])
            ->when($groupId, fn ($query) => $query->where('academic_group_id', $groupId))
            ->when($user?->isAdmin(), fn ($query) => $query->visibleTo($user))
            ->when(! $user?->isAdmin(), function ($query) use ($user, $groupId) {
                $memberGroupIds = $this->accessibleGroupIds($user);

                if ($groupId) {
                    abort_unless($memberGroupIds->contains((int) $groupId), 403);
                }

                $query->where(function ($scoped) use ($memberGroupIds, $user) {
                    $scoped->where(function ($personal) use ($user) {
                        $personal->whereNull('academic_group_id')
                            ->where('user_id', $user->id);
                    })->orWhereIn('academic_group_id', $memberGroupIds);
                });
            })
            ->when($type && $type !== 'All', fn ($query) => $query->where('type', $type))
            ->when($status && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->when(! $adminView, fn ($query) => $query->where('status', 'approved'))
            ->latest()
            ->get()
            ->map(fn (AcademicResource $resource) => $this->resourcePayload($resource));

        return response()->json(['resources' => $resources]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_if(in_array($request->user()?->access_status, ['Read-only', 'Blocked'], true), 403);

        $attributes = $request->validate([
            'groupId' => ['nullable', 'integer', 'exists:academic_groups,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(self::RESOURCE_TYPES)],
            'size' => ['nullable', 'string', 'max:50'],
            'url' => ['nullable', 'string', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'max:20480', 'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,jpg,jpeg,png,gif,webp,webm,mp3,wav,ogg,m4a,aac'],
        ]);

        $user = $request->user();
        $group = null;

        if (! empty($attributes['groupId'])) {
            $group = $this->authorizeGroupAccess($request, (int) $attributes['groupId']);
        }

        $universityId = $group?->university_id ?? $user->university_id;

        $file = $request->file('file');
        $url = $attributes['url'] ?? null;
        $size = $attributes['size'] ?? null;
        $type = $attributes['type'] ?? null;

        if ($file) {
            $type = $this->typeFromExtension($file->getClientOriginalExtension());
            // Keep voice notes / audio in a dedicated folder per the storage layout.
            $folder = $type === 'AUDIO' ? 'voice-messages' : 'academic-resources';
            $path = $file->store($folder, 'public');
            $url = '/storage/'.$path;
            $size = $this->humanSize($file->getSize());
        }

        $resource = AcademicResource::create([
            'university_id' => $universityId,
            'academic_group_id' => $attributes['groupId'] ?? null,
            'user_id' => $user->id,
            'name' => $attributes['name'],
            'type' => $type ?? 'OTHER',
            'size' => $size,
            'url' => $url,
            'description' => $attributes['description'] ?? null,
            'status' => $user->isAdmin() ? 'approved' : 'pending',
        ])->load(['group', 'uploader']);

        return response()->json(['resource' => $this->resourcePayload($resource)], 201);
    }

    public function update(Request $request, AcademicResource $resource): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isAdmin(), 403);
        Tenancy::authorizeUniversity($user, $resource->university_id);

        $attributes = $request->validate([
            'status' => ['required', Rule::in(['approved', 'pending', 'rejected'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $previousStatus = $resource->status;
        $resource->update($attributes);
        $resource->load(['group', 'uploader']);

        if (
            $resource->uploader
            && in_array($attributes['status'], ['approved', 'rejected'], true)
            && $previousStatus !== $attributes['status']
        ) {
            $isApproved = $attributes['status'] === 'approved';
            NotificationService::notify(
                $resource->uploader,
                'resource_moderation',
                $isApproved ? 'Resource approved' : 'Resource rejected',
                $isApproved
                    ? "\"{$resource->name}\" is now visible to your group."
                    : "\"{$resource->name}\" was not approved. Contact your admin for details.",
                $resource->academic_group_id ? '/groups/'.$resource->academic_group_id : '/resources',
                $resource->academic_group_id,
            );
        }

        return response()->json(['resource' => $this->resourcePayload($resource)]);
    }

    public function file(Request $request, AcademicResource $resource): StreamedResponse
    {
        $this->authorizeResourceAccess($request, $resource);

        $path = $this->storagePathFromUrl($resource->url);
        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File not found.');

        return Storage::disk('public')->response($path, $resource->name, [
            'Content-Type' => $this->contentTypeFor($resource, $path),
            'Content-Disposition' => 'inline; filename="'.addslashes($resource->name).'"',
            'Accept-Ranges' => 'bytes',
        ]);
    }

    public function download(Request $request, AcademicResource $resource): StreamedResponse
    {
        $this->authorizeResourceAccess($request, $resource);

        $path = $this->storagePathFromUrl($resource->url);
        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File not found.');

        return Storage::disk('public')->download($path, $resource->name);
    }

    public function destroy(Request $request, AcademicResource $resource): JsonResponse
    {
        $user = $request->user();
        $isOwner = $resource->user_id === $user?->id;
        $isManagingAdmin = $user?->isSuperAdmin()
            || ($user?->isUniversityAdmin() && (int) $resource->university_id === (int) $user->university_id);

        abort_unless($isOwner || $isManagingAdmin, 403);

        $this->deleteStoredFile($resource->url);
        $resource->delete();

        return response()->json(['deleted' => true]);
    }

    private function resourcePayload(AcademicResource $resource): array
    {
        return [
            'id' => $resource->id,
            'groupId' => $resource->academic_group_id ? (string) $resource->academic_group_id : null,
            'groupName' => $resource->group?->name,
            'messageId' => $resource->group_message_id,
            'authorId' => $resource->user_id,
            'uploaderId' => $resource->user_id,
            'uploaderName' => $resource->uploader?->name,
            'name' => $resource->name,
            'type' => $resource->type,
            'size' => $resource->size,
            'url' => $resource->url,
            'viewUrl' => "/api/resources/{$resource->id}/file",
            'downloadUrl' => "/api/resources/{$resource->id}/download",
            'mediaKind' => match ($resource->type) {
                'IMAGE' => 'photo',
                'AUDIO' => 'audio',
                default => 'file',
            },
            'description' => $resource->description,
            'status' => $resource->status,
            'date' => $resource->created_at?->toIso8601String(),
        ];
    }

    private function authorizeResourceAccess(Request $request, AcademicResource $resource): void
    {
        $user = $request->user();
        abort_unless($user, 403);

        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isUniversityAdmin()) {
            Tenancy::authorizeUniversity($user, $resource->university_id);

            return;
        }

        abort_if($resource->status !== 'approved', 403, 'This resource is not available.');

        if ($resource->academic_group_id) {
            abort_unless(
                $this->accessibleGroupIds($user)->contains($resource->academic_group_id),
                403,
                'You can only access resources for groups you belong to.',
            );

            return;
        }

        abort_unless($resource->user_id === $user->id, 403);
    }

    private function contentTypeFor(AcademicResource $resource, string $path): string
    {
        $extension = strtolower(pathinfo($resource->name, PATHINFO_EXTENSION));

        return match ($extension) {
            'webm' => 'audio/webm',
            'ogg' => 'audio/ogg',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            default => Storage::disk('public')->mimeType($path) ?: 'application/octet-stream',
        };
    }

    private function storagePathFromUrl(?string $url): ?string
    {
        if (! $url || ! str_contains($url, '/storage/')) {
            return null;
        }

        return str($url)->after('/storage/')->toString();
    }

    private function authorizeGroupAccess(Request $request, int $groupId): AcademicGroup
    {
        $group = AcademicGroup::query()->findOrFail($groupId);
        $user = $request->user();

        if ($user?->isSuperAdmin()) {
            return $group;
        }

        if ($user?->isUniversityAdmin()) {
            Tenancy::authorizeUniversity($user, $group->university_id);

            return $group;
        }

        abort_unless(
            $this->accessibleGroupIds($user)->contains($group->id),
            403,
            'You can only access resources for groups you belong to.',
        );

        return $group;
    }

    private function accessibleGroupIds(User $user)
    {
        return GroupAccess::accessibleGroupIds($user);
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = max($bytes, 0);
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, $unit === 0 ? 0 : 1).' '.$units[$unit];
    }

    private function typeFromExtension(string $extension): string
    {
        return match (strtolower($extension)) {
            'pdf' => 'PDF',
            'doc' => 'DOC',
            'docx' => 'DOCX',
            'ppt' => 'PPT',
            'pptx' => 'PPTX',
            'xls' => 'XLS',
            'xlsx', 'csv' => 'XLSX',
            'jpg', 'jpeg', 'png', 'gif', 'webp' => 'IMAGE',
            'webm', 'mp3', 'wav', 'ogg', 'm4a', 'aac' => 'AUDIO',
            default => 'OTHER',
        };
    }

    private function deleteStoredFile(?string $url): void
    {
        if (! $url || ! str_contains($url, '/storage/')) {
            return;
        }

        $path = str($url)->after('/storage/')->toString();
        Storage::disk('public')->delete($path);
    }
}
