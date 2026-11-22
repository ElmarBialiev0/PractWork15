<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\User;
use App\Jobs\VeryLongJob;
use App\Events\NewArticleEvent;
use App\Notifications\NewArticleNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;

class ArticleController 
{
    // Получение списка новостей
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

        return response()->json([
            'success' => true,
            'message' => 'Список новостей получен!',
            'data' => $articles
        ]);
    }

    // Получение одной новости
    public function show($id)
    {
        $article = Cache::rememberForever(
            'article_' . $id,
            function () use ($id) {
                return Article::with('comments.user')->findOrFail($id);
            }
        );

        Gate::authorize('view', $article);

        return response()->json([
            'success' => true,
            'message' => 'Новость получена!',
            'data' => $article
        ]);
    }

    // Создание новости
    public function store(Request $request)
    {
        Gate::authorize('create', Article::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'nullable|string|max:255',
            'description' => 'required|string',
            'author' => 'required|string|max:255',
        ]);

        $article = Article::create($validated);

        // Очищаем кэш списка новостей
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

        // Отправляем email через очередь
        VeryLongJob::dispatch($article);

        // Отправляем онлайн-уведомление через Pusher
        NewArticleEvent::dispatch($article);

        return response()->json([
            'success' => true,
            'message' => 'Новость успешно добавлена!',
            'data' => $article
        ], 201);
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

        return response()->json([
            'success' => true,
            'message' => 'Новость успешно обновлена!',
            'data' => $article
        ]);
    }

    // Удаление новости
    public function destroy($id)
    {
        $article = Article::findOrFail($id);

        Gate::authorize('delete', $article);

        $article->delete();

        // Очищаем весь кэш
        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Новость успешно удалена!'
        ]);
    }
}
