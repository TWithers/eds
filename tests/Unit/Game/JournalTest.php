<?php

namespace Tests\Unit\Game;

use App\Game\Journal;
use Tests\TestCase;

class JournalTest extends TestCase
{
    public function test_journal_can_be_created_with_basic_properties()
    {
        $journal = new Journal(
            id: 1,
            title: 'Test Journal',
            research_cost: 2
        );

        $this->assertEquals(1, $journal->getId());
        $this->assertEquals('Test Journal', $journal->getTitle());
        $this->assertEquals(2, $journal->getResearchCost());
        $this->assertEquals([], $journal->getSymbolTypes());
        $this->assertEquals([], $journal->getImmediateRewards());
        $this->assertEquals(0, $journal->getEndGamePoints());
        $this->assertEquals([], $journal->getJournalActions());
        $this->assertEquals('', $journal->getImagePath());
        $this->assertFalse($journal->isStarter());
        $this->assertFalse($journal->isAnchor());
        $this->assertTrue($journal->isRegular());
    }

    public function test_journal_can_be_created_with_full_properties()
    {
        $journal = new Journal(
            id: 5,
            title: 'Conservation Research',
            research_cost: 3,
            symbol_types: ['green_diamond', 'yellow_circle'],
            immediate_rewards: [
                'player' => ['reputation', 'promotion'],
                'others' => ['disc'],
            ],
            end_game_points: 2,
            journal_actions: ['conserve_at_depth', 'travel_extra'],
            image_path: '/images/journals/5-conservation-research.jpg',
            is_starter: true,
            is_anchor: false
        );

        $this->assertEquals(5, $journal->getId());
        $this->assertEquals('Conservation Research', $journal->getTitle());
        $this->assertEquals(3, $journal->getResearchCost());
        $this->assertEquals(['green_diamond', 'yellow_circle'], $journal->getSymbolTypes());
        $this->assertEquals(['reputation', 'promotion'], $journal->getPlayerRewards());
        $this->assertEquals(['disc'], $journal->getOtherPlayersRewards());
        $this->assertEquals(2, $journal->getEndGamePoints());
        $this->assertEquals(['conserve_at_depth', 'travel_extra'], $journal->getJournalActions());
        $this->assertTrue($journal->isStarter());
        $this->assertFalse($journal->isAnchor());
        $this->assertFalse($journal->isRegular());
    }

    public function test_journal_type_identification()
    {
        $starterJournal = new Journal(1, 'Starter', 0, is_starter: true);
        $anchorJournal = new Journal(2, 'Anchor', 0, is_anchor: true);
        $regularJournal = new Journal(3, 'Regular', 0);

        $this->assertEquals('starter', $starterJournal->getType());
        $this->assertEquals('anchor', $anchorJournal->getType());
        $this->assertEquals('regular', $regularJournal->getType());

        $this->assertTrue($starterJournal->isStarter());
        $this->assertTrue($anchorJournal->isAnchor());
        $this->assertTrue($regularJournal->isRegular());
    }

    public function test_journal_action_methods()
    {
        $journal = new Journal(
            id: 1,
            title: 'Action Journal',
            research_cost: 2,
            journal_actions: ['travel_extra', 'conserve_at_depth', 'travel_extra']
        );

        $this->assertTrue($journal->hasAction('travel_extra'));
        $this->assertTrue($journal->hasAction('conserve_at_depth'));
        $this->assertFalse($journal->hasAction('promote'));

        $this->assertEquals(2, $journal->getActionCount('travel_extra'));
        $this->assertEquals(1, $journal->getActionCount('conserve_at_depth'));
        $this->assertEquals(0, $journal->getActionCount('promote'));

        $this->assertTrue($journal->hasOngoingBenefits());
    }

    public function test_journal_symbol_requirements()
    {
        $journal = new Journal(
            id: 1,
            title: 'Symbol Journal',
            research_cost: 3,
            symbol_types: ['brown_x', 'green_diamond', 'brown_x']
        );

        $this->assertTrue($journal->requiresSymbol('brown_x'));
        $this->assertTrue($journal->requiresSymbol('green_diamond'));
        $this->assertFalse($journal->requiresSymbol('yellow_circle'));

        $this->assertEquals(['brown_x', 'green_diamond'], $journal->getUniqueSymbolTypes());
        $this->assertEquals(['brown_x' => 2, 'green_diamond' => 1], $journal->getSymbolRequirements());
    }

    public function test_can_be_published_with_symbol_validation()
    {
        $journal = new Journal(
            id: 1,
            title: 'Multi-Symbol Journal',
            research_cost: 2,
            symbol_types: ['brown_x', 'brown_x', 'green_diamond']
        );

        // Player has enough symbols
        $sufficientSymbols = ['brown_x' => 3, 'green_diamond' => 1, 'yellow_circle' => 2];
        $this->assertTrue($journal->canBePublishedWith($sufficientSymbols));

        // Player has exact symbols
        $exactSymbols = ['brown_x' => 2, 'green_diamond' => 1];
        $this->assertTrue($journal->canBePublishedWith($exactSymbols));

        // Player doesn't have enough brown_x
        $insufficientBrownX = ['brown_x' => 1, 'green_diamond' => 1];
        $this->assertFalse($journal->canBePublishedWith($insufficientBrownX));

        // Player missing green_diamond
        $missingGreen = ['brown_x' => 2];
        $this->assertFalse($journal->canBePublishedWith($missingGreen));

        // Empty symbols
        $this->assertFalse($journal->canBePublishedWith([]));
    }

    public function test_journal_value_calculation()
    {
        $lowValueJournal = new Journal(
            id: 1,
            title: 'Low Value',
            research_cost: 1,
            immediate_rewards: ['player' => ['reputation']],
            end_game_points: 1
        );

        $highValueJournal = new Journal(
            id: 2,
            title: 'High Value',
            research_cost: 4,
            immediate_rewards: ['player' => ['reputation', 'coordination', 'promotion']],
            end_game_points: 3,
            journal_actions: ['travel_extra', 'conserve_at_depth']
        );

        $this->assertFalse($lowValueJournal->isHighValue());
        $this->assertTrue($highValueJournal->isHighValue());

        // High value journal should have higher total value
        $this->assertGreaterThan($lowValueJournal->getTotalValue(), $highValueJournal->getTotalValue());
    }

    public function test_journal_has_ongoing_benefits()
    {
        $journalWithActions = new Journal(1, 'With Actions', 2, journal_actions: ['promote']);
        $journalWithoutActions = new Journal(2, 'Without Actions', 2);

        $this->assertTrue($journalWithActions->hasOngoingBenefits());
        $this->assertFalse($journalWithoutActions->hasOngoingBenefits());
    }

    public function test_from_array_creates_journal_correctly()
    {
        $data = [
            'id' => 10,
            'title' => 'Array Created Journal',
            'research_cost' => 3,
            'symbol_types' => ['yellow_circle', 'brown_x'],
            'immediate_rewards' => [
                'player' => ['inspiration', 'promotion'],
                'others' => ['coordination'],
            ],
            'end_game_points' => 2,
            'journal_actions' => ['double_dive'],
            'image_path' => '/images/journals/test.jpg',
            'is_starter' => false,
            'is_anchor' => true,
        ];

        $journal = Journal::fromArray($data);

        $this->assertEquals(10, $journal->getId());
        $this->assertEquals('Array Created Journal', $journal->getTitle());
        $this->assertEquals(3, $journal->getResearchCost());
        $this->assertEquals(['yellow_circle', 'brown_x'], $journal->getSymbolTypes());
        $this->assertEquals(['inspiration', 'promotion'], $journal->getPlayerRewards());
        $this->assertEquals(['coordination'], $journal->getOtherPlayersRewards());
        $this->assertEquals(2, $journal->getEndGamePoints());
        $this->assertEquals(['double_dive'], $journal->getJournalActions());
        $this->assertEquals('/images/journals/test.jpg', $journal->getImagePath());
        $this->assertFalse($journal->isStarter());
        $this->assertTrue($journal->isAnchor());
    }

    public function test_from_array_handles_missing_optional_fields()
    {
        $data = [
            'id' => 15,
            'title' => 'Minimal Journal',
            'research_cost' => 1,
        ];

        $journal = Journal::fromArray($data);

        $this->assertEquals(15, $journal->getId());
        $this->assertEquals('Minimal Journal', $journal->getTitle());
        $this->assertEquals(1, $journal->getResearchCost());
        $this->assertEquals([], $journal->getSymbolTypes());
        $this->assertEquals([], $journal->getImmediateRewards());
        $this->assertEquals(0, $journal->getEndGamePoints());
        $this->assertEquals([], $journal->getJournalActions());
        $this->assertEquals('', $journal->getImagePath());
        $this->assertFalse($journal->isStarter());
        $this->assertFalse($journal->isAnchor());
    }

    public function test_to_array_returns_correct_structure()
    {
        $journal = new Journal(
            id: 20,
            title: 'Export Journal',
            research_cost: 2,
            symbol_types: ['green_diamond'],
            immediate_rewards: ['player' => ['reputation']],
            end_game_points: 1,
            journal_actions: ['sonar'],
            image_path: '/images/journals/export.jpg',
            is_starter: true,
            is_anchor: false
        );

        $expected = [
            'id' => 20,
            'title' => 'Export Journal',
            'research_cost' => 2,
            'symbol_types' => ['green_diamond'],
            'immediate_rewards' => ['player' => ['reputation']],
            'end_game_points' => 1,
            'journal_actions' => ['sonar'],
            'image_path' => '/images/journals/export.jpg',
            'is_starter' => true,
            'is_anchor' => false,
        ];

        $this->assertEquals($expected, $journal->toArray());
    }

    public function test_get_signature_returns_unique_identifier()
    {
        $starterJournal = new Journal(1, 'Starter', 0, is_starter: true);
        $anchorJournal = new Journal(2, 'Anchor', 0, is_anchor: true);
        $regularJournal = new Journal(3, 'Regular', 0);

        $this->assertEquals('starter_journal_1', $starterJournal->getSignature());
        $this->assertEquals('anchor_journal_2', $anchorJournal->getSignature());
        $this->assertEquals('regular_journal_3', $regularJournal->getSignature());

        // All signatures should be unique
        $signatures = [
            $starterJournal->getSignature(),
            $anchorJournal->getSignature(),
            $regularJournal->getSignature(),
        ];
        $this->assertEquals(3, count(array_unique($signatures)));
    }

    public function test_player_and_other_rewards_extraction()
    {
        $journal = new Journal(
            id: 1,
            title: 'Reward Journal',
            research_cost: 3,
            immediate_rewards: [
                'player' => ['reputation', 'coordination', 'promotion'],
                'others' => ['research', 'disc'],
            ]
        );

        $this->assertEquals(['reputation', 'coordination', 'promotion'], $journal->getPlayerRewards());
        $this->assertEquals(['research', 'disc'], $journal->getOtherPlayersRewards());

        // Test with empty rewards
        $emptyJournal = new Journal(2, 'Empty', 1);
        $this->assertEquals([], $emptyJournal->getPlayerRewards());
        $this->assertEquals([], $emptyJournal->getOtherPlayersRewards());
    }

    public function test_serialized_by_verbs_trait_is_available()
    {
        $journal = new Journal(1, 'Test', 1);

        // Test that the NormalizeToPropertiesAndClassName trait methods are available
        $this->assertTrue(method_exists($journal, 'serializeForVerbs'));
        $this->assertTrue(method_exists($journal, 'deserializeForVerbs'));
    }
}
