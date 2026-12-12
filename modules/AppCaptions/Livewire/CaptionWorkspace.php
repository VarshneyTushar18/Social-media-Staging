<?php

namespace Modules\AppCaptions\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\AppAIStudio\Support\AiContentStudioService;
use Modules\AppCaptions\Models\CaptionLibraryItem;
use Modules\AppTeams\Support\TeamWorkspaceAccess;

#[Title('Captions')]
class CaptionWorkspace extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'source')]
    public string $sourceFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public ?int $editingId = null;
    public bool $editorOpen = false;
    public string $name = '';
    public string $sourceType = 'manual';
    public string $captionStatus = 'active';
    public string $content = '';
    public string $tags = '';
    public string $notes = '';

    public function mount(Request $request): void
    {
        abort_unless($this->captionsEnabled(), 404);

        $editId = $request->integer('edit');
        if ($editId > 0) {
            $this->editCaption($editId);
        }
    }

    public function save(AiContentStudioService $studio): void
    {
        abort_unless($this->captionsEnabled(), 404);

        $this->name = preg_replace('/\s+/u', ' ', trim($this->name)) ?? '';
        $this->content = trim($this->content);
        $this->notes = trim($this->notes);
        $this->tags = trim($this->tags);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'sourceType' => ['required', Rule::in(['ai', 'manual'])],
            'captionStatus' => ['required', Rule::in(['active', 'draft', 'archived'])],
            'content' => ['required', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => [
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $tags = collect(explode(',', (string) $value))->map(fn ($tag) => trim($tag))->filter();

                    if ($tags->count() > 30) {
                        $fail(__('Use 30 tags or fewer.'));

                        return;
                    }

                    if ($tags->contains(fn ($tag) => mb_strlen($tag) > 50)) {
                        $fail(__('Each tag must be 50 characters or fewer.'));
                    }
                },
            ],
        ], [
            'name.required' => __('Enter a caption name.'),
            'name.min' => __('Caption name must be at least 2 characters.'),
            'name.max' => __('Caption name must be 120 characters or fewer.'),
            'content.required' => __('Write the caption content.'),
            'content.max' => __('Caption must be 10000 characters or fewer.'),
            'notes.max' => __('Notes must be 2000 characters or fewer.'),
            'tags.max' => __('Tags must be 1000 characters or fewer.'),
            'sourceType.in' => __('Choose a source from the list.'),
            'captionStatus.in' => __('Choose a status from the list.'),
        ], [
            'sourceType' => __('source'),
            'captionStatus' => __('status'),
        ]);

        $user = auth()->user();
        $workspaceOwnerUserId = $this->workspaceOwnerUserId();
        $tagList = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(function ($tag) {
                $value = Str::of((string) $tag)->ascii()->lower()->trim()->value();
                $value = preg_replace('/[^a-z0-9\\-\\s]+/i', '', $value) ?? '';
                $value = preg_replace('/\\s+/', '-', $value) ?? '';

                return trim($value, '-');
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($this->editingId) {
            $caption = $this->captionQuery()->findOrFail($this->editingId);
            $caption->update([
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($validated['name'], $workspaceOwnerUserId, $caption->id),
                'source_type' => $validated['sourceType'],
                'status' => $validated['captionStatus'],
                'content' => $validated['content'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'tags' => $tagList,
            ]);

            $studio->annotateCaption($caption);
            session()->flash('status', __('Caption updated successfully.'));
        } else {
            $caption = CaptionLibraryItem::query()->create([
                'owner_user_id' => $workspaceOwnerUserId,
                'team_id' => $this->currentTeamId($user),
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($validated['name'], $workspaceOwnerUserId),
                'source_type' => $validated['sourceType'],
                'status' => $validated['captionStatus'],
                'content' => $validated['content'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'tags' => $tagList,
            ]);

            $studio->annotateCaption($caption);
            session()->flash('status', __('Caption saved successfully.'));
        }

        $this->editorOpen = false;
        $this->resetEditorState();
    }

    public function editCaption(int $captionId): void
    {
        abort_unless($this->captionsEnabled(), 404);

        $caption = $this->captionQuery()->findOrFail($captionId);

        $this->editingId = (int) $caption->id;
        $this->name = (string) $caption->name;
        $this->sourceType = (string) $caption->source_type;
        $this->captionStatus = (string) $caption->status;
        $this->content = (string) $caption->content;
        $this->notes = (string) ($caption->notes ?? '');
        $this->tags = implode(', ', $caption->tags ?? []);
        $this->editorOpen = true;

        $this->resetErrorBag();
        $this->resetValidation();
    }

    public function deleteCaption(int $captionId): void
    {
        abort_unless($this->captionsEnabled(), 404);

        $caption = $this->captionQuery()->findOrFail($captionId);
        $wasEditing = $this->editingId === (int) $caption->id;
        $caption->delete();

        if ($wasEditing) {
            $this->resetEditor();
        }

        session()->flash('status', __('Caption deleted successfully.'));
    }

    public function resetEditor(): void
    {
        $this->editorOpen = false;
        $this->resetEditorState();
    }

    public function openCreateEditor(): void
    {
        $this->editorOpen = true;
        $this->resetEditorState();
    }

    protected function resetEditorState(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->sourceType = 'manual';
        $this->captionStatus = 'active';
        $this->content = '';
        $this->tags = '';
        $this->notes = '';
        $this->resetErrorBag();
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->sourceFilter = '';
        $this->statusFilter = '';
    }

    public function render(): View
    {
        abort_unless($this->captionsEnabled(), 404);

        $baseQuery = $this->captionQuery();
        $this->search = mb_substr($this->search, 0, 255);
        $search = trim($this->search);

        $captions = (clone $baseQuery)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('content', 'like', '%'.$search.'%')
                        ->orWhere('notes', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($this->sourceFilter, ['manual', 'ai'], true), fn ($query) => $query->where('source_type', $this->sourceFilter))
            ->when(in_array($this->statusFilter, ['active', 'draft', 'archived'], true), fn ($query) => $query->where('status', $this->statusFilter))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('appcaptions::livewire.index', [
            'captions' => $captions,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'ai' => (clone $baseQuery)->where('source_type', 'ai')->count(),
                'manual' => (clone $baseQuery)->where('source_type', 'manual')->count(),
                'active' => (clone $baseQuery)->where('status', 'active')->count(),
            ],
        ])->layout(theme_view('layouts.app', 'app'), [
            'title' => __('Captions'),
        ]);
    }

    protected function captionQuery()
    {
        return CaptionLibraryItem::query()->ownedBy($this->workspaceOwnerUserId());
    }

    protected function currentTeamId($user): ?int
    {
        return TeamWorkspaceAccess::activeTeam($user)?->id;
    }

    protected function workspaceOwnerUserId(): int
    {
        return TeamWorkspaceAccess::workspaceOwnerUserId(auth()->user());
    }

    protected function uniqueSlug(string $value, int $userId, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($value) ?: 'caption';
        $slug = $baseSlug;
        $counter = 2;

        while (CaptionLibraryItem::query()
            ->ownedBy($userId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        return $slug;
    }

    protected function captionsEnabled(): bool
    {
        $user = auth()->user();
        $team = TeamWorkspaceAccess::activeTeam($user);
        $planOwner = $team?->owner ?: $user;

        return ! $planOwner?->plan || $planOwner->hasPlanFeature('captions');
    }
}
