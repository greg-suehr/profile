<?php

namespace App\Shared\Controller\Admin;

use App\Shared\Entity\ContactMessage;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Messages from the gregsuehr.com and gregishere.com contact forms. Read-only: they come from visitors. */
#[IsGranted('ROLE_ADMIN')]
class ContactMessageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ContactMessage::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Message')
            ->setEntityLabelInPlural('Messages')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['name', 'email', 'message', 'source', 'site']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Received');
        yield TextField::new('name');
        yield EmailField::new('email');
        yield TextField::new('site');
        yield TextField::new('source', 'Came from');
        yield TextField::new('message')->setMaxLength(80)->onlyOnIndex();
        yield TextareaField::new('message')->onlyOnDetail();
        yield DateTimeField::new('notifiedAt', 'Emailed');
        yield TextField::new('notifyError', 'Email error')->hideOnIndex();
    }
}
