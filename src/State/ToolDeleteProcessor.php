<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Tools;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class ToolDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private ProcessorInterface $processor,
        private ParameterBagInterface $params
    )
    {}

    /**
     * supprime les fichiers images liés à l'entité supprimée
     *
     * @param Tools $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return void
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        $uploadDir = $this->params->get('kernel.project_dir').'/public/uploads';

        //supprimer le logo
        if($data->getImageUrl()) {
            $imagePath = $uploadDir.'/'.$data->getImageUrl();
            if(file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        //supprimer le thumbnail
        if($data->getThumbnail()) {
            $thumbPath = $uploadDir.'/'.$data->getThumbnail();
            if(file_exists($thumbPath)) {
                unlink($thumbPath);
            }
        }

        return $this->processor->process($data, $operation, $uriVariables, $context);
    }
}