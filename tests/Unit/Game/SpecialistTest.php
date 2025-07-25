<?php

namespace Tests\Unit\Game;

use App\Game\Specialist;
use Tests\TestCase;

class SpecialistTest extends TestCase
{
    public function test_specialist_can_be_created_with_basic_properties()
    {
        $specialist = new Specialist(
            id: 'navigator_1',
            name: 'Navigator',
            specialization: 'navigation',
            tier: 1
        );

        $this->assertEquals('navigator_1', $specialist->getId());
        $this->assertEquals('Navigator', $specialist->getName());
        $this->assertEquals('navigation', $specialist->getSpecialization());
        $this->assertEquals(1, $specialist->getTier());
        $this->assertFalse($specialist->isSenior());
        $this->assertTrue($specialist->isJunior());
    }

    public function test_specialist_can_be_created_with_full_properties()
    {
        $specialist = new Specialist(
            id: 'pilot_2',
            name: 'Expert Pilot',
            specialization: 'piloting',
            tier: 2,
            junior_actions: ['travel', 'sonar'],
            senior_actions: ['travel', 'sonar', 'dive'],
            junior_benefits: ['reputation' => 1],
            senior_benefits: ['reputation' => 2, 'coordination' => 1],
            requirements: ['coordination' => 2],
            is_senior: false
        );

        $this->assertEquals('pilot_2', $specialist->getId());
        $this->assertEquals('Expert Pilot', $specialist->getName());
        $this->assertEquals('piloting', $specialist->getSpecialization());
        $this->assertEquals(2, $specialist->getTier());
        $this->assertEquals(['travel', 'sonar'], $specialist->getJuniorActions());
        $this->assertEquals(['travel', 'sonar', 'dive'], $specialist->getSeniorActions());
        $this->assertEquals(['reputation' => 1], $specialist->getJuniorBenefits());
        $this->assertEquals(['reputation' => 2, 'coordination' => 1], $specialist->getSeniorBenefits());
        $this->assertEquals(['coordination' => 2], $specialist->getRequirements());
        $this->assertFalse($specialist->isSenior());
    }

    public function test_available_actions_returns_correct_actions_based_on_level()
    {
        $specialist = new Specialist(
            id: 'test_specialist',
            name: 'Test Specialist',
            specialization: 'testing',
            tier: 1,
            junior_actions: ['action_a', 'action_b'],
            senior_actions: ['action_a', 'action_b', 'action_c'],
            is_senior: false
        );

        // Junior specialist should get junior actions
        $this->assertEquals(['action_a', 'action_b'], $specialist->getAvailableActions());

        // Senior specialist should get senior actions
        $seniorSpecialist = $specialist->promote();
        $this->assertEquals(['action_a', 'action_b', 'action_c'], $seniorSpecialist->getAvailableActions());
    }

    public function test_available_benefits_returns_correct_benefits_based_on_level()
    {
        $specialist = new Specialist(
            id: 'test_specialist',
            name: 'Test Specialist',
            specialization: 'testing',
            tier: 1,
            junior_benefits: ['reputation' => 1],
            senior_benefits: ['reputation' => 2, 'inspiration' => 1],
            is_senior: false
        );

        // Junior specialist should get junior benefits
        $this->assertEquals(['reputation' => 1], $specialist->getAvailableBenefits());

        // Senior specialist should get senior benefits
        $seniorSpecialist = $specialist->promote();
        $this->assertEquals(['reputation' => 2, 'inspiration' => 1], $seniorSpecialist->getAvailableBenefits());
    }

    public function test_promote_creates_new_senior_specialist()
    {
        $juniorSpecialist = new Specialist(
            id: 'promotable_specialist',
            name: 'Promotable Specialist',
            specialization: 'testing',
            tier: 3,
            is_senior: false
        );

        $seniorSpecialist = $juniorSpecialist->promote();

        // Should be different instances
        $this->assertNotSame($juniorSpecialist, $seniorSpecialist);

        // Original should still be junior
        $this->assertTrue($juniorSpecialist->isJunior());
        $this->assertFalse($juniorSpecialist->isSenior());

        // New instance should be senior
        $this->assertTrue($seniorSpecialist->isSenior());
        $this->assertFalse($seniorSpecialist->isJunior());

        // Other properties should be the same
        $this->assertEquals($juniorSpecialist->getId(), $seniorSpecialist->getId());
        $this->assertEquals($juniorSpecialist->getName(), $seniorSpecialist->getName());
        $this->assertEquals($juniorSpecialist->getTier(), $seniorSpecialist->getTier());
    }

    public function test_can_be_recruited_by_checks_player_attributes()
    {
        $specialist = new Specialist(
            id: 'requirement_specialist',
            name: 'Requirement Specialist',
            specialization: 'testing',
            tier: 2,
            requirements: ['reputation' => 2, 'coordination' => 1]
        );

        // Player meets requirements
        $qualifiedPlayer = ['reputation' => 3, 'coordination' => 2, 'inspiration' => 1];
        $this->assertTrue($specialist->canBeRecruitedBy($qualifiedPlayer));

        // Player doesn't meet reputation requirement
        $unqualifiedPlayer1 = ['reputation' => 1, 'coordination' => 2];
        $this->assertFalse($specialist->canBeRecruitedBy($unqualifiedPlayer1));

        // Player doesn't meet coordination requirement
        $unqualifiedPlayer2 = ['reputation' => 3, 'coordination' => 0];
        $this->assertFalse($specialist->canBeRecruitedBy($unqualifiedPlayer2));

        // Player with no attributes
        $emptyPlayer = [];
        $this->assertFalse($specialist->canBeRecruitedBy($emptyPlayer));
    }

    public function test_specialist_with_no_requirements_can_be_recruited_by_anyone()
    {
        $specialist = new Specialist(
            id: 'no_req_specialist',
            name: 'No Requirements Specialist',
            specialization: 'testing',
            tier: 1,
            requirements: []
        );

        $emptyPlayer = [];
        $playerWithAttributes = ['reputation' => 5, 'coordination' => 3];

        $this->assertTrue($specialist->canBeRecruitedBy($emptyPlayer));
        $this->assertTrue($specialist->canBeRecruitedBy($playerWithAttributes));
    }

    public function test_has_action_checks_available_actions()
    {
        $specialist = new Specialist(
            id: 'action_specialist',
            name: 'Action Specialist',
            specialization: 'testing',
            tier: 1,
            junior_actions: ['travel', 'sonar'],
            senior_actions: ['travel', 'sonar', 'dive'],
            is_senior: false
        );

        // Junior level checks
        $this->assertTrue($specialist->hasAction('travel'));
        $this->assertTrue($specialist->hasAction('sonar'));
        $this->assertFalse($specialist->hasAction('dive'));
        $this->assertFalse($specialist->hasAction('nonexistent'));

        // Senior level checks
        $seniorSpecialist = $specialist->promote();
        $this->assertTrue($seniorSpecialist->hasAction('travel'));
        $this->assertTrue($seniorSpecialist->hasAction('sonar'));
        $this->assertTrue($seniorSpecialist->hasAction('dive'));
        $this->assertFalse($seniorSpecialist->hasAction('nonexistent'));
    }

    public function test_has_action_works_with_complex_action_structures()
    {
        $specialist = new Specialist(
            id: 'complex_action_specialist',
            name: 'Complex Action Specialist',
            specialization: 'testing',
            tier: 1,
            junior_actions: [
                'travel' => ['cost' => 1, 'bonus' => true],
                'sonar',
            ],
            is_senior: false
        );

        $this->assertTrue($specialist->hasAction('travel'));
        $this->assertTrue($specialist->hasAction('sonar'));
        $this->assertFalse($specialist->hasAction('dive'));
    }

    public function test_get_action_config_returns_correct_configuration()
    {
        $specialist = new Specialist(
            id: 'config_specialist',
            name: 'Config Specialist',
            specialization: 'testing',
            tier: 1,
            junior_actions: [
                'travel' => ['cost' => 1, 'bonus' => true],
                'sonar',
            ],
            is_senior: false
        );

        $travelConfig = $specialist->getActionConfig('travel');
        $this->assertEquals(['cost' => 1, 'bonus' => true], $travelConfig);

        $sonarConfig = $specialist->getActionConfig('sonar');
        $this->assertEquals([], $sonarConfig); // Simple string actions have no configuration

        $nonexistentConfig = $specialist->getActionConfig('nonexistent');
        $this->assertEquals([], $nonexistentConfig);
    }

    public function test_has_benefit_and_get_benefit_value_work_correctly()
    {
        $specialist = new Specialist(
            id: 'benefit_specialist',
            name: 'Benefit Specialist',
            specialization: 'testing',
            tier: 1,
            junior_benefits: ['reputation' => 2, 'coordination' => 1],
            senior_benefits: ['reputation' => 3, 'coordination' => 2, 'inspiration' => 1],
            is_senior: false
        );

        // Junior level
        $this->assertTrue($specialist->hasBenefit('reputation'));
        $this->assertTrue($specialist->hasBenefit('coordination'));
        $this->assertFalse($specialist->hasBenefit('inspiration'));

        $this->assertEquals(2, $specialist->getBenefitValue('reputation'));
        $this->assertEquals(1, $specialist->getBenefitValue('coordination'));
        $this->assertNull($specialist->getBenefitValue('inspiration'));

        // Senior level
        $seniorSpecialist = $specialist->promote();
        $this->assertTrue($seniorSpecialist->hasBenefit('reputation'));
        $this->assertTrue($seniorSpecialist->hasBenefit('coordination'));
        $this->assertTrue($seniorSpecialist->hasBenefit('inspiration'));

        $this->assertEquals(3, $seniorSpecialist->getBenefitValue('reputation'));
        $this->assertEquals(2, $seniorSpecialist->getBenefitValue('coordination'));
        $this->assertEquals(1, $seniorSpecialist->getBenefitValue('inspiration'));
    }

    public function test_from_array_creates_specialist_correctly()
    {
        $data = [
            'id' => 'array_specialist',
            'name' => 'Array Created Specialist',
            'specialization' => 'array_creation',
            'tier' => 3,
            'junior_actions' => ['action1', 'action2'],
            'senior_actions' => ['action1', 'action2', 'action3'],
            'junior_benefits' => ['reputation' => 1],
            'senior_benefits' => ['reputation' => 2],
            'requirements' => ['coordination' => 2],
            'is_senior' => true,
        ];

        $specialist = Specialist::fromArray($data);

        $this->assertEquals('array_specialist', $specialist->getId());
        $this->assertEquals('Array Created Specialist', $specialist->getName());
        $this->assertEquals('array_creation', $specialist->getSpecialization());
        $this->assertEquals(3, $specialist->getTier());
        $this->assertEquals(['action1', 'action2'], $specialist->getJuniorActions());
        $this->assertEquals(['action1', 'action2', 'action3'], $specialist->getSeniorActions());
        $this->assertEquals(['reputation' => 1], $specialist->getJuniorBenefits());
        $this->assertEquals(['reputation' => 2], $specialist->getSeniorBenefits());
        $this->assertEquals(['coordination' => 2], $specialist->getRequirements());
        $this->assertTrue($specialist->isSenior());
    }

    public function test_from_array_handles_missing_optional_fields()
    {
        $data = [
            'id' => 'minimal_specialist',
            'name' => 'Minimal Specialist',
            'specialization' => 'minimal',
            'tier' => 1,
        ];

        $specialist = Specialist::fromArray($data);

        $this->assertEquals('minimal_specialist', $specialist->getId());
        $this->assertEquals('Minimal Specialist', $specialist->getName());
        $this->assertEquals('minimal', $specialist->getSpecialization());
        $this->assertEquals(1, $specialist->getTier());
        $this->assertEquals([], $specialist->getJuniorActions());
        $this->assertEquals([], $specialist->getSeniorActions());
        $this->assertEquals([], $specialist->getJuniorBenefits());
        $this->assertEquals([], $specialist->getSeniorBenefits());
        $this->assertEquals([], $specialist->getRequirements());
        $this->assertFalse($specialist->isSenior());
    }

    public function test_to_array_returns_correct_structure()
    {
        $specialist = new Specialist(
            id: 'export_specialist',
            name: 'Export Specialist',
            specialization: 'exporting',
            tier: 2,
            junior_actions: ['export'],
            senior_actions: ['export', 'advanced_export'],
            junior_benefits: ['reputation' => 1],
            senior_benefits: ['reputation' => 2],
            requirements: ['coordination' => 1],
            is_senior: false
        );

        $expected = [
            'id' => 'export_specialist',
            'name' => 'Export Specialist',
            'specialization' => 'exporting',
            'tier' => 2,
            'junior_actions' => ['export'],
            'senior_actions' => ['export', 'advanced_export'],
            'junior_benefits' => ['reputation' => 1],
            'senior_benefits' => ['reputation' => 2],
            'requirements' => ['coordination' => 1],
            'is_senior' => false,
        ];

        $this->assertEquals($expected, $specialist->toArray());
    }

    public function test_get_signature_returns_unique_identifier()
    {
        $juniorSpecialist = new Specialist(
            id: 'sig_specialist',
            name: 'Signature Specialist',
            specialization: 'navigation',
            tier: 3,
            is_senior: false
        );

        $seniorSpecialist = $juniorSpecialist->promote();

        $this->assertEquals('navigation_tier_3_junior', $juniorSpecialist->getSignature());
        $this->assertEquals('navigation_tier_3_senior', $seniorSpecialist->getSignature());
        $this->assertNotEquals($juniorSpecialist->getSignature(), $seniorSpecialist->getSignature());
    }

    public function test_serialized_by_verbs_trait_is_available()
    {
        $specialist = new Specialist('test', 'Test', 'testing', 1);

        // Test that the NormalizeToPropertiesAndClassName trait methods are available
        $this->assertTrue(method_exists($specialist, 'serializeForVerbs'));
        $this->assertTrue(method_exists($specialist, 'deserializeForVerbs'));
    }
}
