<?php

namespace Tests\Unit;

use App\Models\StaffMember;
use PHPUnit\Framework\TestCase;

class StaffGenderTest extends TestCase
{
    public function test_jenis_kelamin_dari_nip_lalu_dari_nama(): void
    {
        $this->assertSame('P', StaffMember::guessGender('Wahid Ansori', '197105072008012017')); // NIP menang
        $this->assertSame('L', StaffMember::guessGender('Siti', '196902021996011001'));
        $this->assertSame('P', StaffMember::guessGender('Sri Wahyuningsih, S.Pd.', null));
        $this->assertSame('P', StaffMember::guessGender('Endah Purwaningsih', ''));
        $this->assertSame('L', StaffMember::guessGender('Ageng Setiawan', null));
        $this->assertSame('L', StaffMember::guessGender('Muhammad Abdullah', null));
    }
}
