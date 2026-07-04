<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Profile;
use App\Models\Like;
use App\Models\Matche;
use App\Models\Message;
use App\Models\Review;
use App\Models\Subscription;

/**
 * Enrichit le compte de démo (demo@campuscrush.test) avec une expérience complète
 * pour la preview : profil, likes reçus, matchs + conversations, et avis en vedette.
 * Idempotent : peut être relancé sans créer de doublons.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Compte démo + profil ────────────────────────────────
        $demo = User::firstOrCreate(
            ['email' => 'demo@campuscrush.test'],
            ['name' => 'Demo', 'password' => Hash::make('password')]
        );
        $demo->forceFill(['email_verified_at' => now()])->save();

        Profile::updateOrCreate(
            ['user_id' => $demo->id],
            [
                'age' => 22, 'gender' => 'homme', 'ufr' => 'SAT', 'level' => 'M1',
                'bio' => "Étudiant en informatique, fan de basket et de bons cafés ☕🏀",
                'interests' => 'Tech,Sport,Musique', 'field_of_study' => 'Informatique',
                'university' => 'UGB', 'promotion' => 'P30',
                'photo' => file_exists(public_path('images/avatars/H1.jpg')) ? 'avatars/H1.jpg' : null,
            ]
        );
        Subscription::createTrial($demo->id);

        // Pool de profils féminins seedés (hors comptes test), les plus récents d'abord
        $femmes = User::whereHas('profile', fn ($q) => $q->where('gender', 'femme'))
            ->where('email', 'like', '%@ugb.edu.sn')
            ->orderBy('id')
            ->get();

        if ($femmes->count() < 15) {
            $this->command?->warn('DemoSeeder : pas assez de profils féminins seedés — lance d\'abord `php artisan db:seed`.');
            return;
        }

        // ── 2. Likes reçus (apparaissent dans /likes) ──────────────
        // On saute les 5 premières (réservées aux matchs) pour éviter les doublons de logique.
        foreach ($femmes->slice(5, 10) as $f) {
            Like::firstOrCreate(['user_id' => $f->id, 'liked_user_id' => $demo->id]);
        }

        // ── 3. Matchs + conversations (/matches et /messages) ──────
        $openers = [
            ['Salut 👋 j\'ai vu qu\'on est dans la même UFR !', 'Hey ! Oui carrément 😄 tu es en quelle promo ?'],
            ['Coucou, ton bio m\'a fait sourire 😊', 'Haha merci ! Le café c\'est sacré ☕'],
            ['On se croise à la BU un de ces jours ? 📚', 'Avec plaisir ! J\'y suis souvent l\'aprem'],
            ['Team basket toi aussi ? 🏀', 'Toujours ! On fait un match quand tu veux'],
        ];

        foreach ($femmes->take(4) as $i => $f) {
            $match = Matche::firstOrCreate(
                ['user1_id' => $demo->id, 'user2_id' => $f->id]
            );
            if ($match->messages()->count() === 0) {
                Message::create([
                    'match_id' => $match->id, 'sender_id' => $demo->id,
                    'message' => $openers[$i][0], 'created_at' => now()->subHours(6 - $i),
                ]);
                Message::create([
                    'match_id' => $match->id, 'sender_id' => $f->id,
                    'message' => $openers[$i][1], 'created_at' => now()->subHours(6 - $i)->addMinutes(12),
                ]);
            }
        }

        // ── 4. Avis en vedette (landing + admin/reviews) ───────────
        $reviewsData = [
            ['Aïda Kane',      5, "J'ai rencontré des gens super de mon campus, l'appli est top ! 💕"],
            ['Moussa Diop',    5, "Interface claire et vraiment pensée pour nous les étudiants."],
            ['Fatou Diop',     4, "Beaucoup de profils vérifiés, je me sens en confiance."],
            ['Ibrahima Fall',  5, "Le match du jour est une super idée, hâte de voir la suite !"],
            ['Awa Fall',       5, "Simple, rapide, et local. Exactement ce qu'il fallait 🔥"],
        ];
        foreach ($reviewsData as $idx => [$name, $rating, $comment]) {
            $author = User::where('name', $name)->first() ?? $femmes[$idx];
            Review::updateOrCreate(
                ['user_id' => $author->id],
                ['rating' => $rating, 'comment' => $comment, 'status' => 'approved', 'is_featured' => true]
            );
        }

        $this->command?->info('✅ DemoSeeder : profil + 10 likes reçus + 4 matchs avec messages + 5 avis en vedette.');
    }
}
