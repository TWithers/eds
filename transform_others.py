#!/usr/bin/env python3
import json
import sys

def transform_others_to_array(reward_obj):
    """Convert others reward object to array format"""
    if not reward_obj:
        return []
    
    result = []
    for reward_type, quantity in reward_obj.items():
        # Add the reward type 'quantity' number of times
        result.extend([reward_type] * quantity)
    
    return result

def transform_journals_data(data):
    """Transform the entire journals data structure"""
    # Process starter journals
    for journal in data.get('starter_journals', []):
        if 'immediate_rewards' in journal and 'others' in journal['immediate_rewards']:
            journal['immediate_rewards']['others'] = transform_others_to_array(
                journal['immediate_rewards']['others']
            )
    
    # Process regular journals  
    for journal in data.get('regular_journals', []):
        if 'immediate_rewards' in journal and 'others' in journal['immediate_rewards']:
            journal['immediate_rewards']['others'] = transform_others_to_array(
                journal['immediate_rewards']['others']
            )
    
    return data

def main():
    # Read the journals.json file
    input_file = '/Users/timwithers/projects/personal/eds/resources/data/journals.json'
    
    try:
        with open(input_file, 'r', encoding='utf-8') as f:
            data = json.load(f)
        
        # Transform the data
        transformed_data = transform_journals_data(data)
        
        # Write back to the same file
        with open(input_file, 'w', encoding='utf-8') as f:
            json.dump(transformed_data, f, indent=4, ensure_ascii=False)
        
        print("Successfully transformed immediate_rewards.others from object to array format")
        
        # Show some examples of the transformation
        print("\nExamples of transformed entries:")
        
        # Show a few transformed starter journals
        for i, journal in enumerate(data.get('starter_journals', [])[:3]):
            if journal['immediate_rewards']['others']:
                print(f"Starter Journal {journal['id']} ({journal['title']}): {journal['immediate_rewards']['others']}")
        
        # Show a few transformed regular journals with non-empty others
        count = 0
        for journal in data.get('regular_journals', []):
            if journal['immediate_rewards']['others'] and count < 3:
                print(f"Regular Journal {journal['id']} ({journal['title']}): {journal['immediate_rewards']['others']}")
                count += 1
        
        print(f"\nTransformation completed successfully!")
        
    except Exception as e:
        print(f"Error: {e}")
        sys.exit(1)

if __name__ == "__main__":
    main()