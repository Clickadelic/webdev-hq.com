import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/dashboard-layout';
import { dashboard } from '@/routes';
import { index as adminIndex } from '@/routes/admin';
import { type AdminUser, type BreadcrumbItem } from '@/types';
import { router, useForm, usePage } from '@inertiajs/react';
import { flexRender, getCoreRowModel, getFilteredRowModel, getPaginationRowModel, getSortedRowModel, useReactTable, type ColumnDef, type FilterFn, type SortingState } from '@tanstack/react-table';
import { ArrowDown, ArrowUp, ArrowUpDown, Info, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useCallback, useMemo, useState, type FormEvent } from 'react';
import { toast } from 'sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Admin',
        href: adminIndex().url,
    },
    {
        title: 'Users',
        href: '#',
    },
];

type UserFormData = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

function userUrl(userId: string): string {
    return `${adminUsersUrl()}/${encodeURIComponent(userId)}`;
}

function adminUsersUrl(): string {
    return `${adminIndex.url()}/users`;
}

const userGlobalFilter: FilterFn<AdminUser> = (row, _columnId, filterValue) => `${row.original.name} ${row.original.email}`.toLowerCase().includes(String(filterValue).toLowerCase());

function deletionBlockReason(user: AdminUser): string | null {
    if (user.is_current_user) {
        return 'You cannot delete your own account.';
    }

    if (user.owned_teams_count > 0) {
        return "Transfer ownership of this user's teams before deleting the account.";
    }

    if (user.posts_count > 0) {
        return "Reassign or delete this user's posts before deleting the account.";
    }

    return null;
}

export default function AdminUsersPage() {
    const { users } = usePage<{ users: AdminUser[] }>().props;
    const [sorting, setSorting] = useState<SortingState>([]);
    const [globalFilter, setGlobalFilter] = useState('');
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<AdminUser | null>(null);
    const [userToDelete, setUserToDelete] = useState<AdminUser | null>(null);
    const { data, setData, post, patch, processing, errors, reset, clearErrors } = useForm<UserFormData>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const openEditDialog = useCallback(
        (user: AdminUser) => {
            setEditingUser(user);
            setData({
                name: user.name,
                email: user.email,
                password: '',
                password_confirmation: '',
            });
            clearErrors();
            setIsFormOpen(true);
        },
        [clearErrors, setData],
    );

    const columns = useMemo<ColumnDef<AdminUser>[]>(
        () => [
            {
                accessorKey: 'id',
                header: 'User ID',
                cell: ({ row }) => (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <Button type="button" variant="ghost" size="icon-sm" aria-label={`Show user ID for ${row.original.name}`}>
                                <Info className="size-4" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent side="right">{row.original.id}</TooltipContent>
                    </Tooltip>
                ),
            },
            {
                accessorKey: 'name',
                header: ({ column }) => (
                    <Button type="button" variant="ghost" className="-ml-3" onClick={() => column.toggleSorting(column.getIsSorted() === 'asc')}>
                        Name
                        {column.getIsSorted() === 'asc' ? <ArrowUp className="size-4" /> : column.getIsSorted() === 'desc' ? <ArrowDown className="size-4" /> : <ArrowUpDown className="size-4" />}
                    </Button>
                ),
                cell: ({ row }) => (
                    <div className="flex items-center gap-2 font-medium">
                        {row.original.name}
                        {row.original.is_current_user && <span className="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">You</span>}
                    </div>
                ),
            },
            {
                accessorKey: 'email',
                header: 'Email',
            },
            {
                accessorKey: 'email_verified_at',
                header: 'Email status',
                cell: ({ row }) =>
                    row.original.email_verified_at ? (
                        <span className="text-sm text-emerald-700 dark:text-emerald-400">Verified</span>
                    ) : (
                        <span className="text-sm text-muted-foreground">Unverified</span>
                    ),
            },
            {
                accessorKey: 'teams_count',
                header: 'Teams',
            },
            {
                accessorKey: 'is_platform_admin',
                header: 'Access',
                cell: ({ row }) =>
                    row.original.is_platform_admin ? (
                        <span className="rounded-full bg-primary/10 px-2 py-1 text-xs font-medium text-primary">Platform admin</span>
                    ) : (
                        <span className="text-sm text-muted-foreground">User</span>
                    ),
            },
            {
                id: 'actions',
                header: () => <span className="sr-only">Actions</span>,
                cell: ({ row }) => {
                    const user = row.original;
                    const blockReason = deletionBlockReason(user);

                    return (
                        <div className="flex flex-col items-end gap-1">
                            <div className="flex items-center justify-end gap-2">
                                <Button type="button" variant="outline" size="sm" onClick={() => openEditDialog(user)}>
                                    <Pencil className="size-3.5" />
                                    Edit
                                </Button>
                                <Button type="button" variant="destructive" size="sm" disabled={!user.can_delete} title={blockReason ?? undefined} onClick={() => setUserToDelete(user)}>
                                    <Trash2 className="size-3.5" />
                                    Delete
                                </Button>
                            </div>
                            {blockReason && <span className="max-w-64 text-right text-xs whitespace-normal text-muted-foreground">{blockReason}</span>}
                        </div>
                    );
                },
            },
        ],
        [openEditDialog, setUserToDelete],
    );

    const table = useReactTable({
        data: users,
        columns,
        state: { sorting, globalFilter },
        onSortingChange: setSorting,
        onGlobalFilterChange: setGlobalFilter,
        globalFilterFn: userGlobalFilter,
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getSortedRowModel: getSortedRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        initialState: { pagination: { pageSize: 10 } },
    });

    function openCreateDialog() {
        setEditingUser(null);
        reset();
        clearErrors();
        setIsFormOpen(true);
    }

    function closeFormDialog(open: boolean) {
        setIsFormOpen(open);

        if (!open) {
            setEditingUser(null);
            reset();
            clearErrors();
        }
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                closeFormDialog(false);
                toast.success(editingUser ? 'User updated.' : 'User created.');
            },
            onError: () => toast.error(editingUser ? 'User update failed.' : 'User creation failed.'),
        };

        if (editingUser) {
            patch(userUrl(editingUser.id), options);
            return;
        }

        post(adminUsersUrl(), options);
    }

    function handleDelete(user: AdminUser) {
        router.delete(userUrl(user.id), {
            preserveScroll: true,
            onSuccess: () => {
                setUserToDelete(null);
                toast.success('User deleted.');
            },
			// @ts-ignore
            onError: (responseErrors) => toast.error(responseErrors.user ?? 'User deletion failed.'),
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-semibold">Users</h1>
                        <p className="text-sm text-muted-foreground">{users.length} total users</p>
                    </div>
                    <Button type="button" onClick={openCreateDialog}>
                        <Plus className="size-4" />
                        Add user
                    </Button>
                </div>

                <div className="relative max-w-sm">
                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input aria-label="Search users" placeholder="Search by name or email" value={globalFilter} onChange={(event) => setGlobalFilter(event.target.value)} className="pl-9" />
                </div>

                <div className="overflow-hidden rounded-lg border bg-background">
                    <Table>
                        <TableHeader>
                            {table.getHeaderGroups().map((headerGroup) => (
                                <TableRow key={headerGroup.id}>
                                    {headerGroup.headers.map((header) => (
                                        <TableHead key={header.id} className={header.id === 'actions' ? 'text-right' : header.id === 'email_verified_at' ? 'w-28 max-w-28 whitespace-normal' : header.id === 'id' ? 'w-px' : undefined}>
                                            {header.isPlaceholder ? null : flexRender(header.column.columnDef.header, header.getContext())}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            ))}
                        </TableHeader>
                        <TableBody>
                            {table.getRowModel().rows.length > 0 ? (
                                table.getRowModel().rows.map((row) => (
                                    <TableRow key={row.id}>
                                        {row.getVisibleCells().map((cell) => (
                                            <TableCell key={cell.id} className={cell.column.id === 'actions' ? 'text-right' : cell.column.id === 'email_verified_at' ? 'w-28 max-w-28 whitespace-normal' : undefined}>
                                                {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                ))
                            ) : (
                                <TableRow>
                                    <TableCell colSpan={columns.length} className="py-12 text-center text-muted-foreground">
                                        {users.length === 0 ? 'No users found.' : 'No users match your search.'}
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <div className="flex items-center justify-between gap-4">
                    <p className="text-sm text-muted-foreground">{table.getFilteredRowModel().rows.length} matching users</p>
                    <div className="flex items-center gap-2">
                        <Button type="button" variant="outline" size="sm" onClick={() => table.previousPage()} disabled={!table.getCanPreviousPage()}>
                            Previous
                        </Button>
                        <span className="text-sm text-muted-foreground">
                            Page {table.getState().pagination.pageIndex + 1} of {Math.max(table.getPageCount(), 1)}
                        </span>
                        <Button type="button" variant="outline" size="sm" onClick={() => table.nextPage()} disabled={!table.getCanNextPage()}>
                            Next
                        </Button>
                    </div>
                </div>
            </div>

            <Dialog open={isFormOpen} onOpenChange={closeFormDialog}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{editingUser ? 'Edit user' : 'Create user'}</DialogTitle>
                        <DialogDescription>{editingUser ? "Update the user's name, email, or password." : 'Create an account with a name, email, and temporary password.'}</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="user-name">Name</Label>
                            <Input id="user-name" value={data.name} autoComplete="name" required onChange={(event) => setData('name', event.target.value)} />
                            {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="user-email">E-Mail</Label>
                            <Input id="user-email" type="email" value={data.email} autoComplete="email" required onChange={(event) => setData('email', event.target.value)} />
                            {errors.email && <p className="text-sm text-destructive">{errors.email}</p>}
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="user-password">Password {editingUser ? '(leave blank to keep current)' : ''}</Label>
                            <Input
                                id="user-password"
                                type="password"
                                value={data.password}
                                autoComplete="new-password"
                                required={!editingUser}
                                onChange={(event) => setData('password', event.target.value)}
                            />
                            {errors.password && <p className="text-sm text-destructive">{errors.password}</p>}
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="user-password-confirmation">Confirm password</Label>
                            <Input
                                id="user-password-confirmation"
                                type="password"
                                value={data.password_confirmation}
                                autoComplete="new-password"
                                required={!editingUser || data.password.length > 0}
                                onChange={(event) => setData('password_confirmation', event.target.value)}
                            />
                            {errors.password_confirmation && <p className="text-sm text-destructive">{errors.password_confirmation}</p>}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => closeFormDialog(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving...' : editingUser ? 'Save changes' : 'Create user'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <AlertDialog
                open={userToDelete !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setUserToDelete(null);
                    }
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Delete user?</AlertDialogTitle>
                        <AlertDialogDescription>
                            This permanently deletes {userToDelete?.name}
                            &apos;s account. Users who own teams or authored posts cannot be deleted until that content is transferred or removed.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            onClick={(event) => {
                                event.preventDefault();
                                if (userToDelete) {
                                    handleDelete(userToDelete);
                                }
                            }}
                        >
                            Delete user
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </AppLayout>
    );
}
