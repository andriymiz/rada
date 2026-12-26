<?php

namespace App\Enums;

enum EdrFileType: string
{
    case LegalEntities = 'UO';
    case IndividualEntrepreneurs = 'FOP';
    case LegalEntityBranches = 'FSU';

    public function archiveUrl(): string
    {
        $resourceId = match ($this) {
            self::LegalEntities => 'd40cc921-39bb-44fd-be06-dc02589f45c6',
            self::IndividualEntrepreneurs => 'c262938f-cce7-4489-a805-2fd7c5a44e0b',
            self::LegalEntityBranches => '2b7eeee3-6c29-4ba8-8c35-1618974830eb',
        };

        return "https://data.gov.ua/dataset/03cc1239-3988-4451-aa0d-aadb77448714/resource/{$resourceId}/download/{$this->archiveFileName()}";
    }

    public function archiveFileName(): string
    {
        return match ($this) {
            self::LegalEntities => 'uo.zip',
            self::IndividualEntrepreneurs => 'fop.zip',
            self::LegalEntityBranches => 'fsu.zip',
        };
    }

    public function xmlFileName(): string
    {
        return match ($this) {
            self::LegalEntities => 'UO.xml',
            self::IndividualEntrepreneurs => 'FOP.xml',
            self::LegalEntityBranches => 'FSU.xml',
        };
    }

    public function archivePath(): string
    {
        return "edr/{$this->archiveFileName()}";
    }

    public function xmlPath(): string
    {
        return "edr/{$this->xmlFileName()}";
    }
}
