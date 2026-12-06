<?php

declare(strict_types=1);

namespace App\Photo\Models;

final class RegionInfo
{
    /**
     * @param  array<string, int|string>  $AppliedToDimensions
     * @param  RegionInfoRegion[]  $RegionList
     */
    public function __construct(
        public array $AppliedToDimensions,
        public array $RegionList
    ) {}

    /**
     * @param array{
     *   AppliedToDimensions?: array<string, int|string>,
     *   RegionList?: array<int, array<string, mixed>>
     * }|null $data
     */
    public static function fromArray(?array $data): self
    {
        if ($data === null) {
            return new self([], []);
        }
        $regions = [];
        foreach ($data['RegionList'] ?? [] as $region) {
            $regions[] = RegionInfoRegion::fromArray($region);
        }

        return new self(
            $data['AppliedToDimensions'] ?? [],
            $regions
        );
    }

    /**
     * The names of the faces, each once in the order of the regions: the persone of the photo. The faces without a name
     * and the regions of another type (a pet, the focus) are left out, as are the keywords of the photo, where
     * Lightroom writes the persone together with the argomenti (BATTESIMO, MATRIMONIO).
     *
     * @return list<string>
     */
    public function nomiDeiVolti(): array
    {
        $nomi = [];
        foreach ($this->RegionList as $regione) {
            $nome = mb_trim($regione->Name);
            if ($regione->eUnVolto() && $nome !== '' && ! in_array(mb_strtolower($nome), array_map(mb_strtolower(...), $nomi), true)) {
                $nomi[] = $nome;
            }
        }

        return $nomi;
    }

    /**
     * @return array{AppliedToDimensions: array<string, int|string>, RegionList: array<int, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'AppliedToDimensions' => $this->AppliedToDimensions,
            'RegionList' => array_map(fn (RegionInfoRegion $r): array => $r->toArray(), $this->RegionList),
        ];
    }
}

final class RegionInfoRegion
{
    /**
     * @param  array<string, float>  $Area
     */
    public function __construct(
        public array $Area,
        public string $Name,
        public float|int $Rotation,
        public string $Type
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['Area'] ?? [],
            $data['Name'] ?? '',
            $data['Rotation'] ?? 0,
            $data['Type'] ?? ''
        );
    }

    /** Whether the region is a face, as Lightroom draws them: the other types are a pet, the focus, a barcode. */
    public function eUnVolto(): bool
    {
        return mb_strtolower($this->Type) === 'face';
    }

    /**
     * The box of the region from its top-left corner, normalized to the photo as it is shown (MWG keeps the centre).
     *
     * @return array{left: float, top: float, width: float, height: float}
     */
    public function riquadro(): array
    {
        $larghezza = (float) ($this->Area['W'] ?? 0);
        $altezza = (float) ($this->Area['H'] ?? 0);

        return [
            'left' => (float) ($this->Area['X'] ?? 0) - $larghezza / 2,
            'top' => (float) ($this->Area['Y'] ?? 0) - $altezza / 2,
            'width' => $larghezza,
            'height' => $altezza,
        ];
    }

    /**
     * @return array{Area: array<string, float>, Name: string, Rotation: float|int, Type: string}
     */
    public function toArray(): array
    {
        return [
            'Area' => $this->Area,
            'Name' => $this->Name,
            'Rotation' => $this->Rotation,
            'Type' => $this->Type,
        ];
    }
}
