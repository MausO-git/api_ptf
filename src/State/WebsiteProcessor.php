<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Website;
use App\Repository\ToolsRepository;
use App\Repository\WebsiteRepository;
use App\Service\ImageService;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class WebsiteProcessor implements ProcessorInterface
{
    public function __construct(
        private ProcessorInterface $processor,
        private ParameterBagInterface $params,
        private ImageService $imageService,
        private RequestStack $requestStack,
        private ValidatorInterface $validator,
        private ToolsRepository $toolsRepository,
        private WebsiteRepository $websiteRepository
    )
    {}

    /**
     * gère l'upload des fichiers image et remplis les différents champs dans la bdd
     *
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariable
     * @param array $context
     * @return void
     */
    public function process(mixed $data, Operation $operation, array $uriVariable = [], array $context = [])
    {
        $request = $this->requestStack->getCurrentRequest();

        $spoofedMethod = $request->request->get('_method');

        // vérifier si put (spoofing) sinon créer l'entité si API Platform ne l’a pas fait
        if($spoofedMethod === 'PUT') {
            $operationName = 'put';

            //charger l'entité
            $id = $uriVariable['id'] ?? null;
            if($id) {
                $data = $this->websiteRepository->find($id);
            }

            if(!$data) {
                throw new \Exception("Website introuvable pour le PUT");
            }
        } else {
            $operationName = $operation->getName();
        }

        if ($data === null) {
            $data = new Website();
        }

        // 🔹 Hydratation manuelle (multipart n'est jamais désérialisé)
        $data->setTitle($request->request->get('title'));
        $data->setDescription($request->request->get('description'));
        $data->setUrl($request->request->get('url'));
        $data->setGithubUrl($request->request->get('githubUrl'));
        $data->setFigmaUrl($request->request->get('figmaUrl'));
        $data->setCreatedAt(new \DateTime($request->request->get('createdAt')));

        // 🔹 Tools envoyés par le frontend
        $toolsIds = json_decode($request->request->get('tools') ?? '[]', true);

        // 🔹 Vider la collection actuelle
        foreach ($data->getTools() as $existingTool) {
            $data->removeTool($existingTool);
        }

        // 🔹 Ajouter les nouveaux Tools
        foreach ($toolsIds as $toolId) {
            $tool = $this->toolsRepository->find($toolId);
            if ($tool) {
                $data->addTool($tool);
            }
        }


        // Validation manuelle
        $violations = $this->validator->validate($data);
        if (count($violations) > 0) {
            throw new ValidationFailedException($data, $violations);
        }

        // 🔹 Fichier
        $file = $request->files->get('coverFile');

        if($spoofedMethod !== 'PUT' && !$file) {
            throw new \Exception("coverFile est obligateoir lors du POST");
        }

        // Ignorer le traitement d'image si PUT/PATCH sans nouveau fichier
        if($operationName === 'put' && !$file) {
            return $this->processor->process($data, $operation, $uriVariable, $context);
        }

        if($data instanceof Website && $file instanceof UploadedFile) {
            $uploadDir = $this->params->get('kernel.project_dir').'/public/uploads';
            
            //traitement de l'image
            $result = $this->imageService->processImage(
                $file,
                $uploadDir,
                4,
                3
            );

            //suppression ancienne image
            if($data->getCover() && file_exists($uploadDir.'/'.$data->getCover())) {
                unlink($uploadDir.'/'.$data->getCover());
            }
            //suppression minia
            if ($data->getThumbnail() && file_exists($uploadDir . '/' . $data->getThumbnail())) {
                unlink($uploadDir . '/' . $data->getThumbnail());
            }

            //maj des champs
            $data->setCover($result['cover']);
            $data->setThumbnail($result['thumbnail']);
        }

        return $this->processor->process($data, $operation, $uriVariable, $context);
    }
}

