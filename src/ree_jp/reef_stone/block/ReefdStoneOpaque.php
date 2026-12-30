<?php

namespace ree_jp\reef_stone\block;

use customiesdevs\customies\block\Material;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Opaque;

abstract class ReefdStoneOpaque extends Opaque
{
    /**
     * $texture/$materials are not used here: appearance is supplied via the Model object passed
     * to CustomiesBlockFactory::registerBlock() at registration time (see ReefStonePlugin::init()),
     * not via a per-block component API. Accepted here only so every block class sharing this base
     * has the same constructor signature, since ReefStonePlugin constructs them all generically.
     *
     * @param Material[] $materials
     */
    public function __construct(BlockIdentifier $idInfo, string $name, BlockTypeInfo $typeInfo, string $texture, array $materials = [])
    {
        parent::__construct($idInfo, $name, $typeInfo);
    }
}
