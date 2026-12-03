<?php

namespace Tests\Unit;

use App\Services\Travel\EuroAssist\EuroAssistLookups;
use Tests\TestCase;

/** Our nationalities and relationships matched to Euro Assist's lists, whatever names they use. */
class EuroAssistLookupsTest extends TestCase
{
    public function test_countries_are_matched_by_their_names(): void
    {
        $lookups = EuroAssistLookups::fromArray(['countries' => [
            ['id' => 1, 'name' => 'Libyan Arab Jamahiriya'],
            ['id' => 2, 'name' => 'Korea, Republic of'],
            ['id' => 3, 'name' => "Korea, Democratic People's Republic of"],
            ['id' => 4, 'name' => 'Moldova, Republic of'],
            ['id' => 5, 'name' => 'Congo'],
            ['id' => 6, 'name' => 'Congo, The Democratic Republic of the'],
            ['id' => 7, 'name' => "Cote D'Ivoire"],
            ['id' => 8, 'name' => 'St. Lucia'],
            ['id' => 9, 'name' => 'Turkey'],
            ['id' => 10, 'name' => 'Guinea'],
            ['id' => 11, 'name' => 'Equatorial Guinea'],
            ['id' => 12, 'name' => 'Bahamas, The'],
            ['id' => 13, 'name' => 'Palestinian Territory, Occupied'],
            ['id' => 14, 'name' => 'Ireland'],
            ['id' => 15, 'name' => 'Northern Ireland'],
        ]]);

        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14], array_map(
            fn (string $code) => $lookups->countryId($code),
            ['LY', 'KR', 'KP', 'MD', 'CG', 'CD', 'CI', 'LC', 'TR', 'GN', 'GQ', 'BS', 'PS', 'IE'],
        ));
        $this->assertNull($lookups->countryId('XK'));
        $this->assertNull($lookups->countryId(null));
    }

    public function test_countries_are_matched_by_their_codes_when_they_send_them(): void
    {
        $lookups = EuroAssistLookups::fromArray(['countries' => [
            // Dialling codes are not ISO numbers: Libya's 218 is Ecuador's ISO number.
            ['id' => 7, 'name' => 'Libia', 'phoneCode' => 218],
            ['id' => 8, 'name' => 'Ecuador'],
            ['id' => 9, 'name' => 'Egipto', 'isoCode' => 'eg'],
            ['id' => 10, 'name' => 'Espana', 'isoNumeric' => '724'],
        ]]);

        $this->assertSame(8, $lookups->countryId('EC'));
        $this->assertSame(9, $lookups->countryId('EG'));
        $this->assertSame(10, $lookups->countryId('ES'));
        $this->assertNull($lookups->countryId('LY'));
    }

    public function test_relationships_follow_their_list(): void
    {
        $theirs = EuroAssistLookups::fromArray(['relationships' => [
            ['id' => 1, 'name' => 'Son'], ['id' => 2, 'name' => 'Daughter'], ['id' => 3, 'name' => 'Spouse'],
        ]]);
        $guide = EuroAssistLookups::fromArray(['relationships' => [
            ['id' => 1, 'name' => 'Spouse'], ['id' => 2, 'name' => 'Child'], ['id' => 3, 'name' => 'Parent'],
        ]]);

        $this->assertSame([3, 1, 2, null], [
            $theirs->relationshipId('spouse', 'female'),
            $theirs->relationshipId('child', 'male'),
            $theirs->relationshipId('child', 'female'),
            $theirs->relationshipId('parent', 'male'),
        ]);
        $this->assertSame([1, 2, 2, 3], [
            $guide->relationshipId('spouse', 'male'),
            $guide->relationshipId('child', 'male'),
            $guide->relationshipId('child', 'female'),
            $guide->relationshipId('parent', 'female'),
        ]);
    }
}
