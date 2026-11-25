<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\AnnonceRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

class ProductController extends AbstractController
{
    #[Route('/produits', name: 'list_products')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function index(Request $request, ProductRepository $repo): Response
    {
        $categorie = $request->query->get('categorie') ?: null;
        $search    = $request->query->get('search') ?: null;

        $minPrixRaw = $request->query->get('minPrix');
        $maxPrixRaw = $request->query->get('maxPrix');
        $minPrix = ($minPrixRaw !== null && $minPrixRaw !== '') ? (float) $minPrixRaw : null;
        $maxPrix = ($maxPrixRaw !== null && $maxPrixRaw !== '') ? (float) $maxPrixRaw : null;

        $products = $repo->findWithFilters($categorie, $search, $minPrix, $maxPrix);

        return $this->render('product/index.html.twig', [
            'products'  => $products,
            'categorie' => $categorie,
            'search'    => $search,
            'minPrix'   => $minPrix,
            'maxPrix'   => $maxPrix,
        ]);
    }

    #[Route('/produit/new', name: 'add_product')]
    #[IsGranted('ROLE_VENDEUR')]
    public function new(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/images/products',
                    $newFilename
                );
                $product->setImage($newFilename);
            }

            $product->setVendeur($this->getUser());
            $em->persist($product);
            $em->flush();

            $this->addFlash('success', 'Produit ajouté avec succès !');
            return $this->redirectToRoute('list_products');
        }

        return $this->render('product/form.html.twig', [
            'form'  => $form->createView(),
            'title' => 'Ajouter un produit',
        ]);
    }

    #[Route('/produit/{id}', name: 'show_product')]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/produit/{id}/edit', name: 'edit_product')]
    #[IsGranted('ROLE_VENDEUR')]
    public function edit(Product $product, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($product->getVendeur() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas modifier ce produit.');
        }

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                if ($product->getImage()) {
                    $oldPath = $this->getParameter('kernel.project_dir') . '/public/images/products/' . $product->getImage();
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }

                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('kernel.project_dir') . '/public/images/products',
                    $newFilename
                );
                $product->setImage($newFilename);
            }

            $em->flush();
            $this->addFlash('success', 'Produit modifié avec succès !');
            return $this->redirectToRoute('list_products');
        }

        return $this->render('product/form.html.twig', [
            'form'    => $form->createView(),
            'title'   => 'Modifier le produit',
            'product' => $product,
        ]);
    }

    #[Route('/produit/{id}/delete', name: 'delete_product', methods: ['POST'])]
#[IsGranted('ROLE_VENDEUR')]
public function delete(
    Product $product,
    Request $request,
    EntityManagerInterface $em,
    AnnonceRepository $annonceRepo
): Response {

    if (
        $product->getVendeur() !== $this->getUser()
        && !$this->isGranted('ROLE_ADMIN')
    ) {
        throw $this->createAccessDeniedException();
    }

    if (!$this->isCsrfTokenValid(
        'delete_' . $product->getId(),
        $request->request->get('_token')
    )) {
        $this->addFlash('danger', 'Token de sécurité invalide.');
        return $this->redirectToRoute('list_products');
    }

    // Vérifier si le produit est utilisé dans une annonce
    $annonces = $annonceRepo->findBy([
        'product' => $product
    ]);

    if (count($annonces) > 0) {
        $this->addFlash(
            'danger',
            'Impossible de supprimer ce produit : il est associé à une ou plusieurs annonces.'
        );

        return $this->redirectToRoute('list_products');
    }

    // Supprimer l'image uniquement après validation
    if ($product->getImage()) {
        $imagePath = $this->getParameter('kernel.project_dir')
            . '/public/images/products/'
            . $product->getImage();

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $em->remove($product);
    $em->flush();

    $this->addFlash('success', 'Produit supprimé avec succès.');

    return $this->redirectToRoute('list_products');
}
}
