@extends('layouts.app')
@section('title', 'Draft workspace · '.$document->Title)
@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">Staff drafting workspace</div>
            <h1>{{ $document->Title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-secondary">{{ $document->Types }}</span>
                <x-status-badge :status="$document->Status" />
            </div>
        </div>
        <a href="{{ route('documents.show', $document) }}" class="btn btn-outline-secondary">Document details</a>
    </div>

    @if($document->Status === 'Pending')
        <div class="alert alert-info mb-4" role="status">This document is awaiting Admin review. Draft changes are locked.</div>
    @elseif(in_array($document->Status, ['Approved', 'Authorized'], true))
        <div class="alert alert-success mb-4" role="status">This is the read-only official document. Assigned staff can continue updating linked tasks.</div>
    @endif

    @if($document->Revision_Notes)
        <div class="alert alert-warning mb-4"><strong>Revision notes:</strong> {{ $document->Revision_Notes }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="eyebrow mb-1">Document</div>
                            <h2 class="h5 mb-0">Preview and team</h2>
                        </div>
                        <span class="draft-icon"><i class="bi bi-file-earmark-text"></i></span>
                    </div>

                    <dl class="draft-details">
                        <dt>Author</dt>
                        <dd>{{ $document->uploader?->Username ?? '—' }}</dd>
                        <dt>Created</dt>
                        <dd>{{ $document->created_at->format('M j, Y g:i A') }}</dd>
                        <dt>Description</dt>
                        <dd>{{ $document->Description ?: 'No description provided.' }}</dd>
                    </dl>

                    <div class="draft-attachment">
                        <div>
                            <div class="fw-semibold">Attachment</div>
                            <div class="small text-secondary">{{ $document->File_Path ? basename($document->File_Path) : 'No attachment uploaded' }}</div>
                        </div>
                        @if($document->File_Path)
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.download', $document) }}">Download</a>
                        @endif
                    </div>

                    @if($isEditable)
                        <form class="mt-3" method="POST" action="{{ route('documents.draft.file', $document) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PATCH')
                            <label class="form-label" for="replacementFile">Replace attachment</label>
                            <div class="input-group draft-file-input">
                                <input id="replacementFile" class="form-control" type="file" name="file" required>
                                <button class="btn btn-outline-secondary" type="submit">Replace</button>
                            </div>
                            @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <div class="form-text">Maximum file size: 10 MB.</div>
                        </form>
                    @endif

                    <hr class="my-4">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                        <h3 class="h6 mb-0">Draft team</h3>
                        <span class="text-secondary small">{{ $teamMembers->count() }} member(s)</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($teamMembers as $member)
                            <span class="team-member-pill">
                                <i class="bi bi-person-circle"></i>
                                {{ $member->Username }}
                                <span class="team-role">{{ $member->pivot->access_role }}</span>
                            </span>
                        @endforeach
                    </div>

                    @if($isEditable && $isAuthor)
                        <form class="row g-2 align-items-end" method="POST" action="{{ route('documents.draft.collaborators', $document) }}">
                            @csrf
                            <div class="col-12 col-sm">
                                <label class="form-label" for="collaboratorUser">Invite active Staff</label>
                                <select id="collaboratorUser" class="form-select" name="User_ID" required>
                                    <option value="">Select a staff member</option>
                                    @foreach($collaboratorCandidates as $candidate)
                                        <option value="{{ $candidate->getKey() }}" @selected(old('User_ID') == $candidate->getKey())>{{ $candidate->Username }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-auto">
                                <button class="btn btn-outline-secondary" type="submit" @disabled($collaboratorCandidates->isEmpty())>Add collaborator</button>
                            </div>
                            @error('User_ID')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
                        </form>
                        @if($collaboratorCandidates->isEmpty())
                            <p class="form-text mt-2 mb-0">There are no other active Staff accounts available to invite.</p>
                        @endif
                    @endif

                    @if($isEditable && $isAuthor)
                        <form class="mt-4" method="POST" action="{{ route('documents.draft.submit', $document) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-primary w-100" type="submit">
                                <i class="bi bi-send me-1"></i>Request Approval from Admin
                            </button>
                        </form>
                    @elseif($isEditable)
                        <p class="form-text mt-4 mb-0">Only the document Author can request Admin approval.</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="eyebrow mb-1">Document-scoped</div>
                            <h2 class="h5 mb-0">Draft tasks</h2>
                        </div>
                        <span class="draft-icon draft-icon-teal"><i class="bi bi-list-check"></i></span>
                    </div>

                    @if($isEditable)
                        <form method="POST" action="{{ route('documents.draft.tasks.store', $document) }}" class="mb-3">
                            @csrf
                            <label class="form-label" for="Task_Description">Add a task assigned to you</label>
                            <textarea id="Task_Description" name="Task_Description" class="form-control" rows="2" maxlength="10000" required>{{ old('Task_Description') }}</textarea>
                            @error('Task_Description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <button class="btn btn-primary btn-sm mt-2" type="submit"><i class="bi bi-plus-lg me-1"></i>Add draft task</button>
                        </form>
                    @endif

                    <div class="draft-task-list">
                        @forelse($document->tasks as $task)
                            <article class="draft-task-row">
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $task->Task_Description }}</div>
                                        <div class="small text-secondary">Assigned to {{ $task->assignedUser?->Username ?? '—' }}</div>
                                    </div>
                                    <x-status-badge :status="$task->Status" />
                                </div>
                                @if((int) $task->User_ID === (int) auth()->id() && in_array($task->Status, ['Assigned', 'In Progress'], true))
                                    @php($nextTaskStatus = $task->Status === 'Assigned' ? 'In Progress' : 'Completed')
                                    <form method="POST" action="{{ route('tasks.status', $task) }}" class="mt-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="Status" value="{{ $nextTaskStatus }}">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Mark {{ $nextTaskStatus }}</button>
                                    </form>
                                @endif
                            </article>
                        @empty
                            <p class="text-secondary mb-0">No tasks are linked to this document yet.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="eyebrow mb-1">Staff discussion</div>
                            <h2 class="h5 mb-0">Comments</h2>
                        </div>
                        <span class="draft-icon draft-icon-purple"><i class="bi bi-chat-dots"></i></span>
                    </div>

                    @if($isEditable)
                        <form method="POST" action="{{ route('documents.draft.comments.store', $document) }}" class="mb-3">
                            @csrf
                            <label class="form-label" for="Message">Add a note</label>
                            <textarea id="Message" name="Message" class="form-control" rows="2" maxlength="5000" required>{{ old('Message') }}</textarea>
                            @error('Message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <button class="btn btn-primary btn-sm mt-2" type="submit">Post comment</button>
                        </form>
                    @endif

                    <div
                        id="draftCommentFeed"
                        class="draft-comment-feed"
                        aria-live="polite"
                        data-comments-url="{{ route('documents.draft.comments.index', $document) }}"
                        data-last-comment-id="{{ $document->comments->last()?->getKey() ?? 0 }}"
                    >
                        @forelse($document->comments as $comment)
                            <article class="draft-comment" data-comment-id="{{ $comment->getKey() }}">
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-baseline gap-2">
                                    <strong>{{ $comment->user?->Username ?? 'Staff member' }}</strong>
                                    <time class="small text-secondary">{{ $comment->created_at->format('M j, Y g:i A') }}</time>
                                </div>
                                <p class="mb-0 mt-1">{{ $comment->Message }}</p>
                            </article>
                        @empty
                            <p class="text-secondary mb-0" data-empty>No comments yet. Notes from the draft team will appear here.</p>
                        @endforelse
                    </div>
                    <div class="form-text mt-2">New comments are checked automatically.</div>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .draft-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 auto;
            place-items: center;
            border-radius: 15px;
            background: rgba(99, 102, 241, .14);
            color: #A5B4FC;
        }

        .draft-icon-teal {
            background: rgba(20, 184, 166, .14);
            color: #5EEAD4;
        }

        .draft-icon-purple {
            background: rgba(168, 85, 247, .14);
            color: #D8B4FE;
        }

        .draft-details {
            display: grid;
            grid-template-columns: minmax(88px, .35fr) 1fr;
            gap: 10px 14px;
            margin: 0;
            font-size: .86rem;
        }

        .draft-details dt {
            color: var(--muted);
            font-weight: 600;
        }

        .draft-details dd {
            margin: 0;
            overflow-wrap: anywhere;
        }

        .draft-attachment,
        .draft-task-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--soft);
        }

        .draft-task-row {
            display: block;
            background: transparent;
        }

        .draft-task-row + .draft-task-row,
        .draft-comment + .draft-comment {
            margin-top: 10px;
        }

        .team-member-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--soft);
            font-size: .76rem;
            font-weight: 650;
        }

        .team-role {
            color: var(--muted);
            font-size: .68rem;
            font-weight: 600;
        }

        .draft-comment-feed {
            max-height: 360px;
            overflow-y: auto;
        }

        .draft-comment {
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--soft);
            font-size: .84rem;
            overflow-wrap: anywhere;
        }

        @media (max-width: 575.98px) {
            .draft-attachment { flex-direction: column; align-items: flex-start; }
            .draft-attachment > div { min-width: 0; overflow-wrap: anywhere; }
            .draft-file-input { flex-direction: column; gap: 8px; }
            .draft-file-input > .form-control { width: 100%; min-width: 0; flex: auto; border-radius: 13px !important; }
            .draft-file-input > .btn { align-self: flex-start; border-radius: 999px !important; }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const feed = document.getElementById('draftCommentFeed');
            if (!feed) {
                return;
            }

            let lastCommentId = Number(feed.dataset.lastCommentId || 0);

            const appendComment = (comment) => {
                const article = document.createElement('article');
                article.className = 'draft-comment';
                article.dataset.commentId = String(comment.id);

                const header = document.createElement('div');
                header.className = 'd-flex flex-column flex-sm-row justify-content-between align-items-baseline gap-2';

                const author = document.createElement('strong');
                author.textContent = comment.username;
                const timestamp = document.createElement('time');
                timestamp.className = 'small text-secondary';
                timestamp.textContent = comment.created_at;
                header.append(author, timestamp);

                const message = document.createElement('p');
                message.className = 'mb-0 mt-1';
                message.textContent = comment.message;
                article.append(header, message);

                feed.querySelector('[data-empty]')?.remove();
                feed.append(article);
                lastCommentId = Math.max(lastCommentId, Number(comment.id));
            };

            const refreshComments = async () => {
                try {
                    const response = await fetch(`${feed.dataset.commentsUrl}?after=${lastCommentId}`, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) {
                        throw new Error(`Comment refresh failed with status ${response.status}.`);
                    }

                    const comments = await response.json();
                    comments.forEach(appendComment);
                } catch (error) {
                    console.error('Unable to refresh draft comments.', error);
                }
            };

            window.setInterval(refreshComments, 7000);
        });
    </script>
@endpush
