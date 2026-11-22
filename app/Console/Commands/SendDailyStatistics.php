<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\User;

class SendDailyStatistics extends Command
{
    protected $signature = 'statistics:send';

    protected $description = 'Отправка ежедневной статистики сайта модератору';

    public function handle(): int
    {
        // Количество просмотров статей за сегодня
        $viewsCount = ArticleView::whereDate('created_at', today())->count();

        // Количество новых комментариев за сегодня
        $commentsCount = Comment::whereDate('created_at', today())->count();

        // Находим модератора
        $moderator = User::whereHas('role', function ($query) {
            $query->where('name', 'moderator');
        })->first();

        if (!$moderator) {
            $this->error('Модератор не найден!');
            return self::FAILURE;
        }

        // Формируем письмо
        $message = "Статистика использования сайта за " . today()->format('d.m.Y') . "\n\n";
        $message .= "Количество просмотров новостей: " . $viewsCount . "\n";
        $message .= "Количество новых комментариев: " . $commentsCount . "\n";

        // Отправляем статистику на почту модератору
        Mail::raw($message, function ($mail) use ($moderator) {
            $mail->to($moderator->email)
                ->subject('Ежедневная статистика сайта');
        });

        $this->info('Статистика успешно отправлена модератору!');

        return self::SUCCESS;
    }
}
