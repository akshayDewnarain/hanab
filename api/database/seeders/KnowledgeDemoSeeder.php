<?php

namespace Database\Seeders;

use Domain\Auth\Models\User;
use Domain\KnowledgeBase\Models\KnowledgeArticle;
use Domain\KnowledgeBase\Models\KnowledgeCategory;
use Domain\KnowledgeBase\Models\KnowledgeTag;
use Domain\KnowledgeBase\Support\ArticleContent;
use Illuminate\Database\Seeder;

class KnowledgeDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $authorId = User::query()->where('email', 'admin@hanab.test')->value('id')
            ?? User::query()->orderBy('id')->value('id');

        $categories = [
            ['name' => 'Werkwijze', 'slug' => 'werkwijze', 'icon' => 'material-symbols:menu-book-outline-rounded', 'sort_order' => 10, 'description' => 'Afspraken voor intake, planning en uitvoering.'],
            ['name' => 'Veiligheid', 'slug' => 'veiligheid', 'icon' => 'material-symbols:health-and-safety-outline-rounded', 'sort_order' => 20, 'description' => 'Veilig werken op locatie.'],
            ['name' => 'Klantportaal', 'slug' => 'klantportaal', 'icon' => 'material-symbols:apartment-rounded', 'sort_order' => 30, 'description' => 'Toelichting bij meldingen van klanten.'],
        ];

        foreach ($categories as $category) {
            KnowledgeCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true],
            );
        }

        foreach ($this->articles() as $article) {
            $this->article($article, $authorId);
        }
    }

    /**
     * @param  array<string, mixed>  $article
     */
    private function article(array $article, mixed $authorId): void
    {
        $prepared = ArticleContent::prepare($this->document($article['paragraphs']));
        $categoryId = KnowledgeCategory::query()->where('slug', $article['category'])->value('id');
        if ($prepared === null || $categoryId === null) {
            return;
        }

        $record = KnowledgeArticle::query()->firstOrNew(['slug' => $article['slug']]);
        if ($record->exists && (int) $record->version > 1) {
            return;
        }

        $record->fill([
            'category_id' => $categoryId,
            'author_id' => $authorId,
            'editor_id' => $authorId,
            'title' => $article['title'],
            'summary' => $article['summary'],
            'content' => $prepared['document'],
            'search_text' => $prepared['text'],
            'status' => KnowledgeArticle::STATUS_PUBLISHED,
            'visibility' => KnowledgeArticle::VISIBILITY_AUTHENTICATED,
            'featured' => $article['featured'],
            'version' => 1,
            'published_at' => $record->published_at ?? now()->subDays($article['age']),
        ])->save();

        $tagIds = [];
        foreach ($article['tags'] as $tagName) {
            $tag = KnowledgeTag::query()->firstOrCreate(
                ['slug' => str($tagName)->slug()->toString()],
                ['name' => $tagName],
            );
            $tagIds[] = $tag->id;
        }
        $record->tags()->sync($tagIds);

        if ($record->revisions()->where('number', 1)->doesntExist()) {
            $record->revisions()->create([
                'number' => 1,
                'title' => $record->title,
                'summary' => $record->summary,
                'content' => $record->content,
                'editor_id' => $authorId,
                'note' => 'Eerste versie',
            ]);
        }
    }

    /**
     * @param  list<string>  $paragraphs
     * @return array<string, mixed>
     */
    private function document(array $paragraphs): array
    {
        return [
            'type' => 'doc',
            'content' => array_map(fn (string $text) => [
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => $text]],
            ], $paragraphs),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function articles(): array
    {
        return [
            [
                'slug' => 'servicemelding-innemen',
                'category' => 'werkwijze',
                'title' => 'Servicemelding innemen',
                'summary' => 'Hoe een melding wordt geregistreerd, beoordeeld en eventueel wordt omgezet naar een werkopdracht.',
                'featured' => true,
                'age' => 6,
                'tags' => ['intake', 'servicemelding'],
                'paragraphs' => [
                    'Een servicemelding is de intake. De status beschrijft alleen of de melding nieuw is, in behandeling is of is afgehandeld.',
                    'Een gekoppelde werkopdracht verandert de meldingsstatus niet. Plan een bezoek pas nadat de opdracht is beoordeeld.',
                    'Publiceer een klantupdate alleen als de tekst voor de klant bedoeld is. Interne notities blijven intern.',
                ],
            ],
            [
                'slug' => 'werkopdracht-afronden',
                'category' => 'werkwijze',
                'title' => 'Werkopdracht afronden',
                'summary' => 'Een bezoek afronden is niet hetzelfde als de werkopdracht afronden.',
                'featured' => true,
                'age' => 4,
                'tags' => ['werkopdracht', 'rapport'],
                'paragraphs' => [
                    'Rond eerst het servicebezoek af met de uitgevoerde werkzaamheden.',
                    'Rond daarna de werkopdracht expliciet af met een resolutie. Het servicerapport blijft intern.',
                    'Een vervolgbezoek mag blijven staan als de opdracht nog open is.',
                ],
            ],
            [
                'slug' => 'veilig-werken-op-locatie',
                'category' => 'veiligheid',
                'title' => 'Veilig werken op locatie',
                'summary' => 'Meld je op locatie, volg de instructies van de servicelocatie en stop bij een onveilige situatie.',
                'featured' => false,
                'age' => 8,
                'tags' => ['veiligheid', 'locatie'],
                'paragraphs' => [
                    'Lees de locatie-instructies voordat je het werk start.',
                    'Meld je bij de receptie of technische dienst als dat op de locatie is aangegeven.',
                    'Leg een bevinding vast als je extra werk of een onveilige situatie aantreft.',
                ],
            ],
            [
                'slug' => 'klantmelding-in-het-portaal',
                'category' => 'klantportaal',
                'title' => 'Klantmelding in het portaal',
                'summary' => 'Klanten kunnen een storing, onderhoudsverzoek of algemene vraag indienen. Een gewenste datum is geen afspraak.',
                'featured' => false,
                'age' => 2,
                'tags' => ['portaal', 'klant'],
                'paragraphs' => [
                    'Een klantbeheerder ziet alle locaties van de eigen organisatie. Een melder ziet alleen gekoppelde locaties en eigen meldingen.',
                    'Het portaal toont geen interne notities, werkopdrachten, bezoeken of bijlagen.',
                    'Hanab beoordeelt de melding en bevestigt de planning afzonderlijk.',
                ],
            ],
        ];
    }
}
