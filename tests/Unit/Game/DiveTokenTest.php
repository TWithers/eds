<?php

namespace Tests\Unit\Game;

use App\Game\DiveToken;
use Tests\TestCase;

class DiveTokenTest extends TestCase
{
    public function test_dive_token_can_be_created_with_basic_properties()
    {
        $token = new DiveToken(
            id: 'token_1',
            research: 3
        );

        $this->assertEquals('token_1', $token->getId());
        $this->assertEquals(3, $token->getResearch());
        $this->assertNull($token->getOptionType());
        $this->assertNull($token->getOptionValue());
        $this->assertFalse($token->hasOption());
    }

    public function test_dive_token_can_be_created_with_options()
    {
        $token = new DiveToken(
            id: 'token_2',
            research: 2,
            option_type: 'attribute_bonus',
            option_value: ['reputation' => 1]
        );

        $this->assertEquals('token_2', $token->getId());
        $this->assertEquals(2, $token->getResearch());
        $this->assertEquals('attribute_bonus', $token->getOptionType());
        $this->assertEquals(['reputation' => 1], $token->getOptionValue());
        $this->assertTrue($token->hasOption());
    }

    public function test_provides_bonus_method_works_correctly()
    {
        $token = new DiveToken(
            id: 'token_3',
            research: 1,
            option_type: 'extra_disc',
            option_value: 1
        );

        $this->assertTrue($token->providesBonus('extra_disc'));
        $this->assertFalse($token->providesBonus('attribute_bonus'));
        $this->assertFalse($token->providesBonus('research'));
    }

    public function test_get_bonus_value_returns_correct_value()
    {
        $token = new DiveToken(
            id: 'token_4',
            research: 2,
            option_type: 'choose_attribute',
            option_value: 2
        );

        $this->assertEquals(2, $token->getBonusValue('choose_attribute'));
        $this->assertNull($token->getBonusValue('extra_disc'));
        $this->assertNull($token->getBonusValue('nonexistent'));
    }

    public function test_from_array_creates_token_correctly()
    {
        $data = [
            'id' => 'array_token',
            'research' => 4,
            'option_type' => 'vessel_move',
            'option_value' => true,
        ];

        $token = DiveToken::fromArray($data);

        $this->assertEquals('array_token', $token->getId());
        $this->assertEquals(4, $token->getResearch());
        $this->assertEquals('vessel_move', $token->getOptionType());
        $this->assertTrue($token->getOptionValue());
    }

    public function test_from_array_handles_missing_optional_fields()
    {
        $data = [
            'id' => 'minimal_token',
            'research' => 1,
        ];

        $token = DiveToken::fromArray($data);

        $this->assertEquals('minimal_token', $token->getId());
        $this->assertEquals(1, $token->getResearch());
        $this->assertNull($token->getOptionType());
        $this->assertNull($token->getOptionValue());
        $this->assertFalse($token->hasOption());
    }

    public function test_to_array_returns_correct_structure()
    {
        $token = new DiveToken(
            id: 'export_token',
            research: 3,
            option_type: 'journal_discount',
            option_value: 1
        );

        $expected = [
            'id' => 'export_token',
            'research' => 3,
            'option_type' => 'journal_discount',
            'option_value' => 1,
        ];

        $this->assertEquals($expected, $token->toArray());
    }

    public function test_to_array_includes_null_values()
    {
        $token = new DiveToken(
            id: 'simple_token',
            research: 2
        );

        $expected = [
            'id' => 'simple_token',
            'research' => 2,
            'option_type' => null,
            'option_value' => null,
        ];

        $this->assertEquals($expected, $token->toArray());
    }

    public function test_serialized_by_verbs_trait_is_available()
    {
        $token = new DiveToken('test', 1);

        // Test that the NormalizeToPropertiesAndClassName trait methods are available
        $this->assertTrue(method_exists($token, 'serializeForVerbs'));
        $this->assertTrue(method_exists($token, 'deserializeForVerbs'));
    }
}
