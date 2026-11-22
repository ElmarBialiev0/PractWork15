<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Mail\ArticleCreated;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Jobs\VeryLongJob;
use App\Events\NewArticleEvent;
use Illuminate\Support\Facades\Cache;

use App\Notifications\NewArticleNotification;
class ArticleController
{
    // Список новостей
// Список новостей
    public function index()
    {
        Gate::authorize('viewAny', Article::class);

        $page = request()->get('page', 1);

        $articles = Cache::remember(
            'articles_page_' . $page,
            600,
            function () {
                return Article::paginate(6);
            }
        );

        return view('articles.index', [
            'articles' => $articles
        ]);
    }

    // Просмотр одной новости

    // Просмотр одной новости
    public function show($id)
    {
        $article = Cache::rememberForever(
            'article_' . $id,
            function () use ($id) {
                return Article::with('comments.user')->findOrFail($id);
            }
        );

        Gate::authorize('view', $article);

        return view('articles.show', [
            'article' => $article
        ]);
    }


    // Форма создания новости
    public function create()
    {
        Gate::authorize('create', Article::class);

        return view('articles.create');
    }

    // Сохранение новой новости

    public function store(Request $request)
    {
        Gate::authorize('create', Article::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'nullable|string|max:255',
            'description' => 'required|string',
            'author' => 'required|string|max:255',
        ]);

        // Сохраняем статью в базе данных
        $article = Article::create($validated);
        // Очищаем кэш всех страниц со списком статей
        $lastPage = (int) ceil(Article::count() / 6);

        for ($page = 1; $page <= $lastPage; $page++) {
            Cache::forget('articles_page_' . $page);
        }
        // Находим модератора
        $moderator = User::whereHas('role', function ($query) {
            $query->where('name', 'moderator');
        })->first();

        // Отправляем уведомление модератору
        if ($moderator) {
            $moderator->notify(new NewArticleNotification($article));
        }
        // Отправляем email модератору через очередь
        VeryLongJob::dispatch($article);

        // Отправляем онлайн-уведомление через Pusher
        NewArticleEvent::dispatch($article);

        return redirect()
            ->route('articles.index')
            ->with('success', 'Новость успешно добавлена!');
    }


    // Форма редактирования
    public function edit($id)
    {
        $article = Article::findOrFail($id);

        Gate::authorize('update', $article);

        return view('articles.edit', [
            'article' => $article
        ]);
    }

    // Обновление новости
    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        Gate::authorize('update', $article);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'nullable|string|max:255',
            'description' => 'required|string',
            'author' => 'required|string|max:255',
        ]);

        $article->update($validated);

        // Очищаем весь кэш
        Cache::flush();

        return redirect()
            ->route('articles.index')
            ->with('success', 'Новость успешно обновлена!');
    }

    // Удаление новости
    public function destroy($id)
    {
        $article = Article::findOrFail($id);

        Gate::authorize('delete', $article);

        $article->delete();
        // Очищаем весь кэш
        Cache::flush();

        return redirect()
            ->route('articles.index')
            ->with('success', 'Новость успешно удалена!');
    }
}
