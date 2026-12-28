<?php

namespace App\Filament\Espace\Pages;

use App\Enums\PostStatus;
use App\Filament\Espace\Support\EspacePage;
use App\Models\CommunityPost;
use App\Support\MemberSpaces;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use UnitEnum;

/**
 * Communauté : questions et réussites partagées entre membres (visibles par tous). Même
 * comportement que l'ancien `Learner\Community` — la modération (masquer, supprimer) se
 * fait dans le back-office.
 */
class Community extends EspacePage
{
    protected static ?string $slug = 'communaute';

    protected static ?string $title = 'Communauté';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Marketplace';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.espace.pages.community';

    #[Validate('required|string|min:5|max:2000', as: 'message')]
    public string $body = '';

    /** Publication à laquelle on répond : changée seulement par `startReply()`. */
    #[Locked]
    public ?int $replyTo = null;

    #[Validate('required|string|min:2|max:2000', as: 'réponse')]
    public string $replyBody = '';

    public static function shouldRegisterNavigation(): bool
    {
        return MemberSpaces::current()->showCommunity();
    }

    public function getSubheading(): ?string
    {
        return 'Posez vos questions, partagez vos réussites. Les échanges sont visibles par tous les membres.';
    }

    public function publish(): void
    {
        $this->validateOnly('body');

        auth()->user()->communityPosts()->create([
            'author_name' => auth()->user()->name,
            'body' => $this->body,
            'status' => PostStatus::Visible,
        ]);

        $this->reset('body');

        Notification::make()->title('Votre message est publié.')->success()->send();
    }

    public function startReply(int $postId): void
    {
        $this->replyTo = $this->replyTo === $postId ? null : $postId;
        $this->replyBody = '';
        $this->resetValidation();
    }

    public function sendReply(): void
    {
        $this->validateOnly('replyBody');

        $post = CommunityPost::visible()->findOrFail($this->replyTo);

        $post->replies()->create([
            'user_id' => auth()->id(),
            'author_name' => auth()->user()->name,
            'body' => $this->replyBody,
            'status' => 'visible',
        ]);
        $post->update(['replies_count' => $post->replies()->count()]);

        $this->reset('replyBody', 'replyTo');

        Notification::make()->title('Réponse envoyée.')->success()->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'posts' => CommunityPost::visible()
                ->with(['replies' => fn ($q) => $q->where('status', 'visible')->oldest()])
                ->latest()
                ->get(),
        ];
    }
}
